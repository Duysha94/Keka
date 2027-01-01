// Signs in on a stand. WordPress puts the cursor into the name field a moment after the page has come; a password typed at that
// very moment would land in the name. So the cursor is waited for first.
module.exports = async (p, base, user, timeout = 90000) => {
  await p.goto(base + '/wp-login.php', { timeout });
  await p.waitForFunction(() => document.activeElement && document.activeElement.id === 'user_login', null, { timeout: 5000 }).catch(() => {});
  await p.fill('#user_login', user); await p.fill('#user_pass', 'admin'); await p.click('#wp-submit');
  await p.waitForURL(/wp-admin/, { waitUntil: 'commit', timeout });
};
