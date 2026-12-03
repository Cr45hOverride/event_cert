<?php
use App\Helpers\Security;
use App\Helpers\View;
use App\Middleware\AuthMiddleware;
?>

<!-- Quick Actions -->
<div class="d-flex flex-wrap gap-2 mb-4">
    <?php if (AuthMiddleware::hasPermission('events')): ?>
        <a href="<?= View::url('events/create.php') ?>" class="btn btn-kismec btn-sm">
            <i class="bi bi-plus-circle me-1"></i>New Event
        </a>
    <?php endif; ?>
    <?php if (AuthMiddleware::hasPermission('participants')): ?>
        <a href="<?= View::url('participants/create.php') ?>" class="btn btn-cyan btn-sm">
            <i class="bi bi-person-plus me-1"></i>Register Participant
        </a>
    <?php endif; ?>
    <?php if (AuthMiddleware::hasPermission('attendance')): ?>
        <a href="<?= View::url('attendance/index.php') ?>" class="btn btn-outline-primary btn-sm bg-white bg-opacity-75">
            <i class="bi bi-clipboard-check me-1"></i>Mark Attendance
        </a>
    <?php endif; ?>
    <?php if (AuthMiddleware::hasPermission('certificates')): ?>
        <a href="<?= View::url('certificates/index.php') ?>" class="btn btn-outline-success btn-sm bg-white bg-opacity-75">
            <i class="bi bi-award me-1"></i>Generate Certificates
        </a>
    <?php endif; ?>
</div>

<!-- Statistical Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-3">
        <div class="glass-card glass-card-hover stat-card h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-label">Total Events</div>
                    <div class="stat-value mt-1"><?= number_format($stats['total_events']) ?></div>
                </div>
                <div class="stat-icon navy"><i class="bi bi-calendar-event"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="glass-card glass-card-hover stat-card h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-label">Participants</div>
                    <div class="stat-value mt-1"><?= number_format($stats['total_participants']) ?></div>
                </div>
                <div class="stat-icon"><i class="bi bi-people"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="glass-card glass-card-hover stat-card h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-label">Present Attendance</div>
                    <div class="stat-value mt-1"><?= number_format($stats['total_attendance']) ?></div>
                </div>
                <div class="stat-icon emerald"><i class="bi bi-person-check"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <div class="glass-card glass-card-hover stat-card h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-label">Certificates Issued</div>
                    <div class="stat-value mt-1"><?= number_format($stats['total_certificates']) ?></div>
                </div>
                <div class="stat-icon amber"><i class="bi bi-award"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-4">
        <div class="glass-card glass-card-hover stat-card h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-label">Emails Sent</div>
                    <div class="stat-value mt-1"><?= number_format($stats['total_emails_sent']) ?></div>
                </div>
                <div class="stat-icon"><i class="bi bi-envelope-check"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-4">
        <div class="glass-card glass-card-hover stat-card h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-label">WhatsApp Sent</div>
                    <div class="stat-value mt-1"><?= number_format($stats['total_whatsapp_sent']) ?></div>
                </div>
                <div class="stat-icon emerald"><i class="bi bi-whatsapp"></i></div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4 col-xl-4">
        <div class="glass-card glass-card-hover stat-card h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-label">Failed Notifications</div>
                    <div class="stat-value mt-1 text-danger"><?= number_format($stats['failed_notifications']) ?></div>
                </div>
                <div class="stat-icon rose"><i class="bi bi-exclamation-octagon"></i></div>
            </div>
        </div>
    </div>
</div>

<!-- Charts -->
<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="glass-card p-3 h-100">
            <h2 class="h6 fw-bold mb-3"><i class="bi bi-bar-chart-line me-2 text-primary"></i>Events by Month</h2>
            <canvas id="eventsChart" height="200"></canvas>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="glass-card p-3 h-100">
            <h2 class="h6 fw-bold mb-3"><i class="bi bi-graph-up me-2 text-info"></i>Certificates Issued by Month</h2>
            <canvas id="certsChart" height="200"></canvas>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="glass-card p-3 h-100">
            <h2 class="h6 fw-bold mb-3"><i class="bi bi-people-fill me-2 text-success"></i>Attendance by Event</h2>
            <canvas id="attendanceChart" height="200"></canvas>
        </div>
    </div>
</div>

<!-- Activity Tables -->
<div class="row g-3">
    <div class="col-lg-6">
        <div class="glass-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Recent Events</h2>
                <a href="<?= View::url('events/index.php') ?>" class="btn btn-sm btn-link text-decoration-none">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-glass table-sm">
                    <thead>
                        <tr><th>Event</th><th>Date</th><th>Status</th><th>Certs</th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($recentEvents)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">No events created yet.</td></tr>
                    <?php else: foreach ($recentEvents as $ev): ?>
                        <tr>
                            <td class="fw-semibold"><?= Security::e($ev['event_name']) ?></td>
                            <td><?= Security::e(Security::formatEventDateRange($ev['start_date'], $ev['end_date'], 'd M Y')) ?></td>
                            <td><span class="badge bg-<?= $ev['status'] === 'Active' ? 'primary' : ($ev['status'] === 'Completed' ? 'success' : 'secondary') ?>"><?= Security::e($ev['status']) ?></span></td>
                            <td><?= (int) $ev['cert_count'] ?> / <?= (int) $ev['registered_count'] ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="glass-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Recent Certificates Generated</h2>
                <a href="<?= View::url('certificates/index.php') ?>" class="btn btn-sm btn-link text-decoration-none">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-glass table-sm">
                    <thead>
                        <tr><th>Reference</th><th>Participant</th><th>Event</th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($recentCertificates)): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">No certificates generated yet.</td></tr>
                    <?php else: foreach ($recentCertificates as $cert): ?>
                        <tr>
                            <td><code><?= Security::e($cert['certificate_number']) ?></code></td>
                            <td><?= Security::e($cert['full_name']) ?></td>
                            <td class="text-truncate" style="max-width: 180px;"><?= Security::e($cert['event_name']) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="glass-card p-3 h-100">
            <h2 class="h6 fw-bold mb-3">Recent Registrations</h2>
            <div class="table-responsive">
                <table class="table table-glass table-sm">
                    <thead>
                        <tr><th>Participant</th><th>Event</th><th>Attendance</th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($recentRegistrations)): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">No registrations yet.</td></tr>
                    <?php else: foreach ($recentRegistrations as $reg): ?>
                        <tr>
                            <td><?= Security::e($reg['full_name']) ?></td>
                            <td><?= Security::e($reg['event_name']) ?></td>
                            <td><span class="badge bg-<?= $reg['attendance_status'] === 'Present' ? 'success' : 'secondary' ?>"><?= Security::e($reg['attendance_status']) ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="glass-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Recent Notifications</h2>
                <a href="<?= View::url('certificates/notifications.php') ?>" class="btn btn-sm btn-link text-decoration-none">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-glass table-sm">
                    <thead>
                        <tr><th>Channel</th><th>Participant</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($recentNotifications)): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">No notifications sent yet.</td></tr>
                    <?php else: foreach ($recentNotifications as $nl): ?>
                        <tr>
                            <td><span class="badge bg-light text-dark border"><?= Security::e(strtoupper($nl['notification_type'])) ?></span></td>
                            <td><?= Security::e($nl['full_name']) ?></td>
                            <td><span class="badge bg-<?= $nl['status'] === 'sent' ? 'success' : ($nl['status'] === 'failed' ? 'danger' : 'warning text-dark') ?>"><?= Security::e(ucfirst($nl['status'])) ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const eventsData = <?= json_encode($eventsByMonth) ?>;
    const certsData = <?= json_encode($certsByMonth) ?>;
    const attData = <?= json_encode($attendanceByEvent) ?>;

    if (document.getElementById('eventsChart')) {
        new Chart(document.getElementById('eventsChart'), {
            type: 'bar',
            data: {
                labels: eventsData.map(r => r.ym),
                datasets: [{
                    label: 'Events',
                    data: eventsData.map(r => Number(r.cnt)),
                    backgroundColor: 'rgba(29, 78, 216, 0.75)',
                    borderRadius: 6
                }]
            },
            options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    }

    if (document.getElementById('certsChart')) {
        new Chart(document.getElementById('certsChart'), {
            type: 'line',
            data: {
                labels: certsData.map(r => r.ym),
                datasets: [{
                    label: 'Certificates',
                    data: certsData.map(r => Number(r.cnt)),
                    borderColor: '#06b6d4',
                    backgroundColor: 'rgba(6, 182, 212, 0.18)',
                    fill: true,
                    tension: 0.35
                }]
            },
            options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    }

    if (document.getElementById('attendanceChart')) {
        new Chart(document.getElementById('attendanceChart'), {
            type: 'bar',
            data: {
                labels: attData.map(r => r.event_name.length > 16 ? r.event_name.slice(0, 16) + '…' : r.event_name),
                datasets: [
                    { label: 'Present', data: attData.map(r => Number(r.present_cnt)), backgroundColor: 'rgba(16, 185, 129, 0.8)', borderRadius: 4 },
                    { label: 'Absent', data: attData.map(r => Number(r.absent_cnt)), backgroundColor: 'rgba(148, 163, 184, 0.6)', borderRadius: 4 }
                ]
            },
            options: { responsive: true, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    }
});
</script>
