<?php
/**
 * ============================================================
 * WAVERESERVE — Lifeguard Schooling Backend Service
 * ============================================================
 * Provides atomic batch capacity checks, assessment grading,
 * and official certificate verification & issuance.
 * ============================================================
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/notification_service.php';

/**
 * Verify a lifeguard certificate by certificate number (`KB-CERT-YYYY-NNNN`).
 *
 * @param string $certificateNumber
 * @return array|null
 */
function verifyLifeguardCertificate(string $certificateNumber): ?array
{
    $db = db();
    $certificateNumber = trim(strtoupper($certificateNumber));
    if ($certificateNumber === '') {
        return null;
    }

    $stmt = $db->prepare(
        'SELECT cert.*,
                te.reference_code AS enrollment_code, te.final_grade, te.completed_at,
                u.first_name, u.last_name,
                ts.batch_code, ts.start_date, ts.end_date,
                tp.title AS program_title, tp.certification_type, tp.duration_weeks,
                iss.first_name AS issuer_first, iss.last_name AS issuer_last
         FROM certificates cert
         JOIN trainee_enrollments te ON te.id = cert.enrollment_id
         JOIN users u ON u.id = te.user_id
         JOIN training_schedules ts ON ts.id = te.schedule_id
         JOIN training_programs tp ON tp.id = ts.program_id
         LEFT JOIN users iss ON iss.id = cert.issued_by
         WHERE cert.certificate_number = ?
         LIMIT 1'
    );
    $stmt->execute([$certificateNumber]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Record a skill assessment for a trainee enrollment and recompute `final_grade`.
 *
 * @param int         $instructorId
 * @param int         $enrollmentId
 * @param string      $skillArea
 * @param float       $score
 * @param string      $result        'pass' | 'fail' | 'pending'
 * @param string|null $remarks
 * @return array
 */
function recordTraineeAssessment(
    int $instructorId,
    int $enrollmentId,
    string $skillArea,
    float $score,
    string $result = 'pass',
    ?string $remarks = null
): array {
    $db = db();
    $skillArea = trim($skillArea);
    $score     = max(0.0, min(100.0, round($score, 2)));
    $passedFlag = ($result === 'pass' || $score >= 75.0) ? 1 : 0;

    $stmtEnr = $db->prepare('SELECT * FROM trainee_enrollments WHERE id = ? LIMIT 1');
    $stmtEnr->execute([$enrollmentId]);
    $enr = $stmtEnr->fetch();
    if (!$enr) {
        return ['success' => false, 'message' => 'Enrollment record not found.'];
    }

    $ownTx = !$db->inTransaction();
    if ($ownTx) {
        $db->beginTransaction();
    }

    try {
        $stmtIns = $db->prepare(
            'INSERT INTO enrollment_assessments
             (enrollment_id, skill_area, score, max_score, passed, assessed_by, assessed_at, remarks)
             VALUES (?, ?, ?, 100.00, ?, ?, NOW(), ?)'
        );
        $stmtIns->execute([$enrollmentId, $skillArea, $score, $passedFlag, $instructorId, $remarks]);
        $assessmentId = (int)$db->lastInsertId();

        $stmtAvg = $db->prepare('SELECT AVG(score) FROM enrollment_assessments WHERE enrollment_id = ?');
        $stmtAvg->execute([$enrollmentId]);
        $avgScore = round((float)$stmtAvg->fetchColumn(), 2);

        $db->prepare('UPDATE trainee_enrollments SET final_grade = ? WHERE id = ?')
           ->execute([$avgScore, $enrollmentId]);

        createNotification(
            (int)$enr['user_id'],
            NOTIF_TRAINING,
            'New Lifeguard Skill Assessment: ' . $skillArea,
            "You scored {$score}% (" . strtoupper($result) . "). Running average: {$avgScore}%.",
            BASE_URL . '/trainee/enrollments.php'
        );

        logActivity($instructorId, 'record_trainee_assessment', 'enrollment_assessments', $assessmentId, null, [
            'enrollment_id' => $enrollmentId,
            'skill_area'    => $skillArea,
            'score'         => $score,
            'result'        => $result,
        ]);

        if ($ownTx) {
            $db->commit();
        }

        return [
            'success'       => true,
            'assessment_id' => $assessmentId,
            'final_grade'   => $avgScore,
            'message'       => "Recorded {$skillArea} assessment ({$score}%).",
        ];
    } catch (Throwable $e) {
        if ($ownTx && $db->inTransaction()) {
            $db->rollBack();
        }
        error_log('recordTraineeAssessment failed: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Could not record trainee assessment.'];
    }
}
