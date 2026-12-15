---
paths:
  - 'app/Http/Controllers/UserPasswordSetupController.php,app/Http/Controllers/Auth/NewPasswordController.php,app/Models/User.php,resources/views/users/index.blade.php'
---

# Views Users

## Track password setup separately from access
Use users.password_set_at for password setup completion and setup_email_sent_at for the latest invitation delivery. Access status remains users.is_active. Only pending users may receive a fresh setup link; completing any valid password reset marks password_set_at.
