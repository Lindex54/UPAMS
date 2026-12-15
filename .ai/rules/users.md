---
paths:
  - 'app/Http/Controllers/UserController.php,app/Http/Requests/StoreUserRequest.php,app/Mail/UserAccountCreated.php,resources/views/users/*.blade.php,resources/views/mail/users/*.blade.php'
---

# Users

## Administrators do not choose user passwords
Creating a user must generate an unguessable internal password and email a short-lived password-broker setup link. The administrator form must never collect, display, or email an initial password; the new user chooses and confirms it on the reset-password screen.
