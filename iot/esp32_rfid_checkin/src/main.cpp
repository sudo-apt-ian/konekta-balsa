#include <Arduino.h>
#include <SPI.h>
#include <Wire.h>
#include <WiFi.h>
#include <HTTPClient.h>
#include <WiFiClientSecure.h>
#include <time.h>
#include <Preferences.h>
#include <MFRC522.h>
#include <Adafruit_SSD1306.h>

// ---- RC522 (SPI) ----
#define SS_PIN   10
#define RST_PIN  4
#define SCK_PIN  12
#define MISO_PIN 13
#define MOSI_PIN 11

// ---- OLED 1 (messages) on Wire ----
#define SDA_PIN  8
#define SCL_PIN  9

// ---- OLED 2 (check-in time) on Wire1 ----
#define SDA2_PIN 15
#define SCL2_PIN 16

// ---- LEDs (each through a 220 ohm resistor) ----
#define GREEN_LED_PIN 7      // accepted
#define RED_LED_PIN   14     // denied

// ---- WiFi (2.4 GHz only; a phone hotspot works) ----
#define WIFI_SSID        "POCO X7 Pro"
#define WIFI_PASS        "12345678"
#define WIFI_BOOT_WAIT_MS 6000
#define TZ_INFO          "PST-8"         // Philippines (UTC+8, no daylight saving)

// ---- Your website ----
// Cards are registered and unregistered on the website. The board loads the
// list from there automatically, and sends every tap back to it.
#define API_BASE         "https://konektabalsa.site/api"
#define API_KEY          "0afecad21413fb818bb41f14edde3afe"   // must match DEVICE_API_KEY on Netlify
#define DEVICE_ID        "esp32-1"
#define CARD_SYNC_MS     15000           // how often the card list is refreshed
#define CARD_SYNC_RETRY_MS 8000          // retry delay after a failed refresh

#define OLED_WIDTH   128
#define OLED_HEIGHT  64
#define I2C_CLOCK_HZ 100000

// ---- Power bank mode ----
// Many power banks switch OFF when the device draws very little current.
// true = keep WiFi and the CPU fully awake so the draw stays steady (about 100 mA+).
#define POWER_BANK_MODE  true

// ---- Timing (milliseconds) ----
#define POWER_SETTLE_MS   1000   // lets a power bank / battery settle before starting
#define SPLASH_DELAY_MS   1500
#define PROCESS_DELAY_MS  1200
#define RESULT_DELAY_MS   2500
#define POLL_DELAY_MS     50
#define OLED_RETRY_MS     3000
#define RFID_CHECK_MS     3000
#define CLOCK_DRAW_MS     1000

// A card must stay "in use" this long before it can be returned
#define MIN_USE_MS        30000UL

// ---- Registered cards (loaded from the website, cached on the board) ----
#define MAX_REG 50
struct RegCard {
  String uid;
  String name;
};
RegCard reg[MAX_REG];
int regCount = 0;
Preferences prefs;

// ---- Card tracking (in use / returned) ----
#define MAX_CARDS 20
struct CardState {
  String uid;
  bool inUse;
  unsigned long since;
};
CardState cards[MAX_CARDS];
int cardCount = 0;

MFRC522 rfid(SS_PIN, RST_PIN);
Adafruit_SSD1306 oled(OLED_WIDTH, OLED_HEIGHT, &Wire, -1);
Adafruit_SSD1306 oled2(OLED_WIDTH, OLED_HEIGHT, &Wire1, -1);

bool oledOk = false;
bool oled2Ok = false;
bool rfidOk = false;
unsigned long lastOledRetry = 0;
unsigned long lastRfidCheck = 0;
unsigned long lastClockDraw = 0;

// ---- Clock / sync state ----
bool ntpStarted = false;
bool timeSynced = false;
bool wifiConfigured = false;
unsigned long lastSync = 0;
bool lastSyncFailed = false;
bool everSynced = false;

// ---- Last event shown on OLED 2 ----
String lastEvent = "";
String lastTime = "";
String lastWho = "";

// ======================= Time =======================
// Real Philippine time from internet time servers. Format: 12:42:07 PM
String nowTime() {
  char buf[20];
  struct tm t;
  if (timeSynced && getLocalTime(&t, 0)) {
    int h = t.tm_hour % 12;
    if (h == 0) h = 12;
    snprintf(buf, sizeof(buf), "%d:%02d:%02d %s", h, t.tm_min, t.tm_sec, t.tm_hour >= 12 ? "PM" : "AM");
    return String(buf);
  }
  unsigned long s = millis() / 1000;
  snprintf(buf, sizeof(buf), "+%02lu:%02lu:%02lu", (s / 3600) % 100, (s / 60) % 60, s % 60);
  return String(buf);
}

// Shorter version for the big text on OLED 2: 12:42 PM
String oledTime() {
  char buf[20];
  struct tm t;
  if (timeSynced && getLocalTime(&t, 0)) {
    int h = t.tm_hour % 12;
    if (h == 0) h = 12;
    snprintf(buf, sizeof(buf), "%d:%02d %s", h, t.tm_min, t.tm_hour >= 12 ? "PM" : "AM");
    return String(buf);
  }
  return nowTime();
}

void updateTime() {
  if (timeSynced || !wifiConfigured) return;
  if (WiFi.status() == WL_CONNECTED && !ntpStarted) {
    configTzTime(TZ_INFO, "ph.pool.ntp.org", "pool.ntp.org", "time.google.com");
    ntpStarted = true;
    Serial.println("WiFi connected, syncing time...");
  }
  if (ntpStarted) {
    struct tm t;
    if (getLocalTime(&t, 0) && t.tm_year >= 124) {
      timeSynced = true;
      Serial.println("Time synced: " + nowTime());
    }
  }
}

// Seconds since 1970 (UTC), or 0 if the clock is not synced yet.
// The server then uses its own accurate time instead.
long nowEpoch() {
  if (!timeSynced) return 0;
  time_t t;
  time(&t);
  return (long)t;
}

// ======================= Registered cards =======================
void saveCache() {
  prefs.putInt("n", regCount);
  for (int i = 0; i < regCount; i++) {
    prefs.putString(("u" + String(i)).c_str(), reg[i].uid);
    prefs.putString(("m" + String(i)).c_str(), reg[i].name);
  }
}

void loadCache() {
  prefs.begin("rfid", false);
  regCount = prefs.getInt("n", 0);
  if (regCount > MAX_REG) regCount = MAX_REG;
  for (int i = 0; i < regCount; i++) {
    reg[i].uid  = prefs.getString(("u" + String(i)).c_str(), "");
    reg[i].name = prefs.getString(("m" + String(i)).c_str(), "");
  }
  Serial.printf("Loaded %d saved card(s) from memory\n", regCount);
}

int findReg(const String &uid) {
  for (int i = 0; i < regCount; i++) {
    if (reg[i].uid == uid) return i;
  }
  return -1;
}

bool isRegistered(const String &uid) {
  return findReg(uid) >= 0;
}

String nameFor(const String &uid) {
  int i = findReg(uid);
  return i >= 0 ? reg[i].name : String("");
}

// Name if there is one, otherwise the card ID
String whoFor(const String &uid) {
  String n = nameFor(uid);
  return n.length() ? n : uid;
}

void removeLocal(const String &uid) {
  int i = findReg(uid);
  if (i < 0) return;
  reg[i] = reg[regCount - 1];
  regCount--;
  saveCache();
  Serial.println("Unregistered (card returned): " + uid);
}

// ======================= Talking to the website =======================
String jsonEscape(const String &s) {
  String o;
  for (unsigned i = 0; i < s.length(); i++) {
    char c = s[i];
    if (c == '"' || c == '\\') { o += '\\'; o += c; }
    else if ((uint8_t)c >= 32) o += c;
  }
  return o;
}

// Download the registered card list. Replaces the board's list when it works.
bool syncCards() {
  WiFiClientSecure client;
  client.setInsecure();                  // skips certificate check (fine for a demo)
  HTTPClient http;
  http.setTimeout(5000);
  if (!http.begin(client, String(API_BASE) + "/cards")) return false;
  http.addHeader("x-api-key", API_KEY);
  int code = http.GET();
  if (code != 200) {
    Serial.printf("Card list: server answered %d\n", code);
    http.end();
    return false;
  }
  String body = http.getString();
  http.end();
  body.trim();
  if (!body.startsWith("[")) return false;

  RegCard tmp[MAX_REG];
  int n = 0;
  int pos = 0;
  while (n < MAX_REG) {
    int u = body.indexOf("\"uid\":\"", pos);
    if (u < 0) break;
    u += 7;
    int ue = body.indexOf('"', u);
    if (ue < 0) break;
    String uid = body.substring(u, ue);
    uid.toUpperCase();
    String name = "";
    pos = ue;
    int nextUid = body.indexOf("\"uid\":\"", ue);
    int m = body.indexOf("\"name\":\"", ue);
    if (m >= 0 && (nextUid < 0 || m < nextUid)) {
      m += 8;
      int me = body.indexOf('"', m);
      if (me >= 0) {
        name = body.substring(m, me);
        pos = me;
      }
    }
    tmp[n].uid = uid;
    tmp[n].name = name;
    n++;
  }

  bool changed = (n != regCount);
  for (int i = 0; i < n && !changed; i++) {
    int j = findReg(tmp[i].uid);
    if (j < 0 || reg[j].name != tmp[i].name) changed = true;
  }
  for (int i = 0; i < n; i++) reg[i] = tmp[i];
  regCount = n;
  if (changed) {
    saveCache();
    Serial.printf("Card list updated: %d registered\n", regCount);
  }
  return true;
}

#define QUEUE_SIZE 20
struct QItem {
  String uid;
  String name;
  String event;
  long epoch;
};
QItem sendQueue[QUEUE_SIZE];
int qHead = 0;
int qCount = 0;
unsigned long lastSendTry = 0;
bool lastSendFailed = false;

void queueEvent(const String &uid, const String &name, const char *event) {
  if (!wifiConfigured) return;
  if (qCount == QUEUE_SIZE) {            // full: drop the oldest
    qHead = (qHead + 1) % QUEUE_SIZE;
    qCount--;
  }
  int tail = (qHead + qCount) % QUEUE_SIZE;
  sendQueue[tail] = {uid, name, String(event), nowEpoch()};
  qCount++;
}

bool postEvent(const QItem &e) {
  WiFiClientSecure client;
  client.setInsecure();
  HTTPClient http;
  http.setTimeout(5000);
  if (!http.begin(client, String(API_BASE) + "/checkin")) return false;
  http.addHeader("Content-Type", "application/json");
  http.addHeader("x-api-key", API_KEY);

  String body = "{\"device\":\"" + String(DEVICE_ID) + "\",\"uid\":\"" + e.uid +
                "\",\"name\":\"" + jsonEscape(e.name) + "\",\"event\":\"" + e.event +
                "\",\"epoch\":" + String(e.epoch) + "}";
  int code = http.POST(body);
  String resp = (code >= 200 && code < 300) ? http.getString() : String("");
  http.end();
  Serial.printf("POST %s %s -> %d\n", e.event.c_str(), e.uid.c_str(), code);

  bool ok = (code >= 200 && code < 300);
  // The website unregisters a card when it is returned; do the same here right away
  if (ok && e.event == "return" && resp.indexOf("\"unregistered\":true") >= 0) {
    removeLocal(e.uid);
  }
  return ok;
}

// Does at most one network job per call. Returns true if it used the network.
bool processQueue() {
  if (qCount == 0 || WiFi.status() != WL_CONNECTED) return false;
  if (millis() - lastSendTry < (lastSendFailed ? 10000UL : 200UL)) return false;
  lastSendTry = millis();
  lastSendFailed = !postEvent(sendQueue[qHead]);
  if (!lastSendFailed) {
    qHead = (qHead + 1) % QUEUE_SIZE;
    qCount--;
  }
  return true;
}

void syncIfDue() {
  if (!wifiConfigured || WiFi.status() != WL_CONNECTED) return;
  unsigned long gap = lastSyncFailed ? CARD_SYNC_RETRY_MS : CARD_SYNC_MS;
  if (everSynced || lastSyncFailed) {
    if (millis() - lastSync < gap) return;
  }
  lastSync = millis();
  bool ok = syncCards();
  lastSyncFailed = !ok;
  if (ok) everSynced = true;
}

// ======================= I2C scanner =======================
void scanBus(TwoWire &bus, const char *name) {
  Serial.printf("Scanning %s...\n", name);
  int found = 0;
  for (uint8_t addr = 1; addr < 127; addr++) {
    bus.beginTransmission(addr);
    if (bus.endTransmission() == 0) {
      Serial.printf("  Found device at 0x%02X\n", addr);
      found++;
    }
  }
  if (!found) Serial.println("  Nothing found - check wiring");
}

// ======================= Text helpers =======================
int fitSize(const String &s, int maxSize) {
  for (int sz = maxSize; sz > 1; sz--) {
    if ((int)s.length() * 6 * sz <= OLED_WIDTH) return sz;
  }
  return 1;
}

void drawCentered(Adafruit_SSD1306 &d, const String &s, int rowTop, int rowHeight, int maxSize) {
  int sz = fitSize(s, maxSize);
  if (8 * sz > rowHeight) sz = max(1, rowHeight / 8);
  int w = s.length() * 6 * sz - sz;
  int h = 8 * sz;
  int x = max(0, (OLED_WIDTH - w) / 2);
  int y = rowTop + (rowHeight - h) / 2;
  d.setTextSize(sz);
  d.setCursor(x, y);
  d.print(s);
}

bool initOled(Adafruit_SSD1306 &d, const char *name) {
  const uint8_t addrs[] = {0x3C, 0x3D};
  for (uint8_t a : addrs) {
    if (d.begin(SSD1306_SWITCHCAPVCC, a, true, false)) {
      Serial.printf("%s found at 0x%02X\n", name, a);
      d.ssd1306_command(SSD1306_DISPLAYON);
      d.dim(false);
      return true;
    }
  }
  Serial.printf("%s not found - check wiring\n", name);
  return false;
}

// ======================= OLED 1: messages =======================
void show(const String &l1, const String &l2 = "") {
  if (!oledOk) return;
  oled.clearDisplay();
  oled.setTextColor(SSD1306_WHITE);
  int row = OLED_HEIGHT / 2;
  drawCentered(oled, l1, 0, row, 2);
  drawCentered(oled, l2, row, row, 2);
  oled.display();
}

// ======================= OLED 2: check-in time =======================
void drawInfo() {
  if (!oled2Ok) return;
  oled2.clearDisplay();
  oled2.setTextColor(SSD1306_WHITE);

  String header = lastEvent.length() ? ("LAST " + lastEvent) : String("CHECK-IN TIME");
  drawCentered(oled2, header, 0, 12, 1);
  drawCentered(oled2, lastTime.length() ? lastTime : String("--:--"), 12, 24, 2);
  drawCentered(oled2, lastWho.length() ? lastWho : String("Tap a card"), 38, 12, 1);
  drawCentered(oled2, "Now " + nowTime(), 52, 12, 1);
  oled2.display();
}

void updateClockDisplay() {
  if (millis() - lastClockDraw < CLOCK_DRAW_MS) return;
  lastClockDraw = millis();
  drawInfo();
}

// Like delay(), but keeps the clock and OLED 2 alive
void waitMs(unsigned long ms) {
  unsigned long s = millis();
  while (millis() - s < ms) {
    updateTime();
    updateClockDisplay();
    delay(5);
  }
}

// ======================= LEDs =======================
void ledsOff() {
  digitalWrite(GREEN_LED_PIN, LOW);
  digitalWrite(RED_LED_PIN, LOW);
}

// Green = accepted, red = denied. LED stays on while the message is shown.
void resultLed(bool accepted) {
  ledsOff();
  digitalWrite(accepted ? GREEN_LED_PIN : RED_LED_PIN, HIGH);
}

// ======================= RFID =======================
bool initRfid() {
  rfid.PCD_Init();
  rfid.PCD_SetAntennaGain(MFRC522::RxGain_max);
  byte ver = rfid.PCD_ReadRegister(MFRC522::VersionReg);
  Serial.printf("RC522 version: 0x%02X\n", ver);
  if (ver == 0x00 || ver == 0xFF) {
    Serial.println("RC522 NOT responding - check wiring/power (3.3V, GND, SDA=10, SCK=12, MOSI=11, MISO=13, RST=4)");
    return false;
  }
  Serial.println("RC522 OK");
  return true;
}

void checkRfid() {
  if (millis() - lastRfidCheck < RFID_CHECK_MS) return;
  lastRfidCheck = millis();

  byte v = rfid.PCD_ReadRegister(MFRC522::VersionReg);
  bool alive = !(v == 0x00 || v == 0xFF);

  if (!alive) {
    Serial.println("RC522 not responding, re-initializing...");
    show("RFID error", "check wiring");
    rfidOk = initRfid();
    if (rfidOk) show("Tap card", "to check in");
  } else if (!rfidOk) {
    rfidOk = true;
    show("Tap card", "to check in");
  }
}

// ======================= Card tracking =======================
int findCard(const String &uid) {
  for (int i = 0; i < cardCount; i++) {
    if (cards[i].uid == uid) return i;
  }
  return -1;
}

int addCard(const String &uid) {
  if (cardCount < MAX_CARDS) {
    cards[cardCount] = {uid, false, 0};
    return cardCount++;
  }
  for (int i = 0; i < MAX_CARDS; i++) {
    if (!cards[i].inUse) {
      cards[i] = {uid, false, 0};
      return i;
    }
  }
  return -1;
}

void showReading() {
  unsigned long start = millis();
  int dots = 0;
  while (millis() - start < PROCESS_DELAY_MS) {
    String d = "";
    for (int i = 0; i <= dots; i++) d += ".";
    show("Reading", d);
    dots = (dots + 1) % 3;
    waitMs(300);
  }
}

void handleCard(const String &uid) {
  // ----- Must be registered (on the website) -----
  if (!isRegistered(uid)) {
    show("DENIED", "Not registered");
    queueEvent(uid, "", "denied");
    Serial.println("DENIED (not registered): " + uid);
    resultLed(false);
    waitMs(RESULT_DELAY_MS);
    ledsOff();
    return;
  }

  int idx = findCard(uid);
  if (idx < 0) idx = addCard(uid);
  if (idx < 0) {
    show("Card list", "full");
    resultLed(false);
    waitMs(RESULT_DELAY_MS);
    ledsOff();
    return;
  }

  CardState &c = cards[idx];
  String who = whoFor(uid);

  // ----- Check in -----
  if (!c.inUse) {
    showReading();
    c.inUse = true;
    c.since = millis();
    lastEvent = "CHECK-IN";
    lastTime = oledTime();
    lastWho = who;
    queueEvent(uid, nameFor(uid), "check_in");
    show("Checked in!", who);
    drawInfo();
    Serial.println("CHECK-IN: " + uid + " " + who + " at " + nowTime());
    resultLed(true);
    waitMs(RESULT_DELAY_MS);
    ledsOff();
    return;
  }

  // ----- Too soon to return -----
  unsigned long elapsed = millis() - c.since;
  if (elapsed < MIN_USE_MS) {
    unsigned long left = (MIN_USE_MS - elapsed + 999) / 1000;
    show("In use! Wait", String(left) + " sec");
    Serial.printf("Too soon for %s, %lus left\n", uid.c_str(), left);
    resultLed(false);
    waitMs(RESULT_DELAY_MS);
    ledsOff();
    return;
  }

  // ----- Return (the website unregisters the card) -----
  showReading();
  c.inUse = false;
  lastEvent = "RETURN";
  lastTime = oledTime();
  lastWho = who;
  queueEvent(uid, nameFor(uid), "return");
  show("Returned", who);
  drawInfo();
  Serial.println("RETURN: " + uid + " " + who + " at " + nowTime());
  resultLed(true);
  waitMs(RESULT_DELAY_MS);
  ledsOff();
}

// ======================= WiFi =======================
void startNetwork() {
  if (strlen(WIFI_SSID) == 0) {
    Serial.println("No WIFI_SSID set: running offline with the saved card list");
    return;
  }
  wifiConfigured = true;
  show("WiFi", "connecting");
  WiFi.mode(WIFI_STA);
  WiFi.setAutoReconnect(true);
  WiFi.begin(WIFI_SSID, WIFI_PASS);
  unsigned long start = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - start < WIFI_BOOT_WAIT_MS) delay(100);

  // Lower WiFi power so its current spikes don't disturb the RFID reader
  WiFi.setTxPower(WIFI_POWER_11dBm);
  if (POWER_BANK_MODE) WiFi.setSleep(false);   // steady current, so the power bank stays on

  if (WiFi.status() == WL_CONNECTED) {
    Serial.println("WiFi connected: " + WiFi.localIP().toString());
    show("Loading", "cards...");
    updateTime();
    syncIfDue();
    rfidOk = initRfid();   // WiFi start-up can upset the reader, so set it up again
    show("Cards loaded", String(regCount) + " registered");
    waitMs(SPLASH_DELAY_MS);
  } else {
    Serial.println("WiFi not connected yet, using the saved card list. Will keep trying.");
    show("No WiFi", "using saved list");
    waitMs(SPLASH_DELAY_MS);
  }
}

// ======================= Setup / loop =======================
void setup() {
  Serial.begin(115200);          // never waits for a PC, so it boots fine on a power bank
  if (POWER_BANK_MODE) setCpuFrequencyMhz(240);
  delay(POWER_SETTLE_MS);

  pinMode(GREEN_LED_PIN, OUTPUT);
  pinMode(RED_LED_PIN, OUTPUT);
  ledsOff();

  Wire.begin(SDA_PIN, SCL_PIN);
  Wire.setClock(I2C_CLOCK_HZ);
  Wire1.begin(SDA2_PIN, SCL2_PIN);
  Wire1.setClock(I2C_CLOCK_HZ);

  scanBus(Wire,  "Wire  (OLED 1, GPIO 8/9)");
  scanBus(Wire1, "Wire1 (OLED 2, GPIO 15/16)");

  oledOk  = initOled(oled, "OLED 1");
  oled2Ok = initOled(oled2, "OLED 2");

  loadCache();

  SPI.begin(SCK_PIN, MISO_PIN, MOSI_PIN, SS_PIN);
  rfidOk = initRfid();

  startNetwork();

  // Quick LED self-test
  digitalWrite(GREEN_LED_PIN, HIGH);
  digitalWrite(RED_LED_PIN, HIGH);
  delay(300);
  ledsOff();

  drawInfo();

  if (rfidOk) {
    show("Tap card", "to check in");
  } else {
    show("RFID error", "check wiring");
  }
}

void loop() {
  if ((!oledOk || !oled2Ok) && millis() - lastOledRetry > OLED_RETRY_MS) {
    lastOledRetry = millis();
    if (!oledOk) {
      oledOk = initOled(oled, "OLED 1");
      if (oledOk) show(rfidOk ? "Tap card" : "RFID error", rfidOk ? "to check in" : "check wiring");
    }
    if (!oled2Ok) oled2Ok = initOled(oled2, "OLED 2");
  }

  checkRfid();
  updateTime();
  updateClockDisplay();

  if (!rfidOk) {
    delay(POLL_DELAY_MS);
    return;
  }

  if (!rfid.PICC_IsNewCardPresent() || !rfid.PICC_ReadCardSerial()) {
    // Idle: do website work (send taps, refresh the card list), one job at a time
    if (!processQueue()) syncIfDue();
    delay(POLL_DELAY_MS);
    return;
  }

  String uid = "";
  for (byte i = 0; i < rfid.uid.size; i++) {
    if (rfid.uid.uidByte[i] < 0x10) uid += "0";
    uid += String(rfid.uid.uidByte[i], HEX);
  }
  uid.toUpperCase();

  rfid.PICC_HaltA();
  rfid.PCD_StopCrypto1();

  handleCard(uid);

  show("Tap card", "to check in");
}
