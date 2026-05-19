/**
 * dashboard.js - Load summary stats on dashboard cards
 */

document.addEventListener('DOMContentLoaded', async () => {
  const user = await initProtectedPage();
  if (!user) return;

  const [ann, asg, files] = await Promise.all([
    apiFetch('announcements.php'),
    apiFetch('assignments.php'),
    apiFetch('upload_file.php'),
  ]);

  const annEl = document.getElementById('stat-announcements');
  const asgEl = document.getElementById('stat-assignments');
  const filesEl = document.getElementById('stat-files');

  if (annEl && ann.data.success) annEl.textContent = ann.data.announcements?.length ?? 0;
  if (asgEl && asg.data.success) asgEl.textContent = asg.data.assignments?.length ?? 0;
  if (filesEl && files.data.success) filesEl.textContent = files.data.files?.length ?? 0;
});
