-- Run with all writers still stopped. Every count must be zero.
SELECT 'mismatched accounts' AS check_name, COUNT(*) AS n
FROM userData d
LEFT JOIN users u ON u.id = d.u_id
LEFT JOIN chats c ON c.id = d.u_id
LEFT JOIN user_chats uc ON uc.user_id = d.u_id AND uc.chat_id = d.u_id
WHERE uc.user_id IS NULL OR NOT (
      BINARY u.nick <=> BINARY d.u_nick AND BINARY u.password <=> BINARY d.u_pass
  AND u.password_version <=> d.u_password_version AND BINARY u.mail <=> BINARY d.u_mail
  AND u.banned <=> d.u_banned AND u.registered_at <=> d.u_registered_at AND u.last_login <=> d.u_last_login
  AND BINARY u.reset_hash <=> BINARY d.u_reset_hash AND u.reset_expires <=> d.u_reset_expires
  AND u.login_failures <=> d.u_login_failures AND u.login_locked_until <=> d.u_login_locked_until
  AND u.last_news <=> d.u_lastnews AND u.style <=> d.u_style
  AND c.server <=> d.u_server AND BINARY c.chat <=> BINARY d.u_chat AND c.banned <=> d.u_banned
  AND c.master_id <=> d.u_id AND c.counting_since <=> d.u_time AND c.invisible <=> d.u_invisible
  AND BINARY c.page <=> BINARY d.u_page AND BINARY c.title <=> BINARY d.u_title AND BINARY c.name <=> BINARY d.u_name
  AND BINARY c.embed_key <=> BINARY d.u_embed_key)
UNION ALL
SELECT 'mismatched reset requests', COUNT(*)
FROM resetRequests r LEFT JOIN reset_requests n ON n.id = r.r_id
WHERE NOT (BINARY n.login <=> BINARY r.r_login AND n.requested_at <=> r.r_time)
UNION ALL
SELECT 'rows without a source', (SELECT COUNT(*) FROM users WHERE id NOT IN (SELECT u_id FROM userData))
  + (SELECT COUNT(*) FROM chats WHERE id NOT IN (SELECT u_id FROM userData))
  + (SELECT COUNT(*) FROM user_chats WHERE user_id NOT IN (SELECT u_id FROM userData) OR chat_id <> user_id)
  + (SELECT COUNT(*) FROM reset_requests WHERE id NOT IN (SELECT r_id FROM resetRequests));
