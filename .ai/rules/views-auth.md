---
paths:
  - 'app/{Http/Controllers/Auth,Http/Requests/Auth}/**/*.php,app/Models/User.php,routes/web.php,resources/views/auth/*.blade.php'
---

# Views Auth

## Username login and private password recovery
UPAMS usernames are lowercase, unique, and the primary login identifier; email remains a backward-compatible login identifier and is the delivery address for reset links. Password-recovery requests must return the same success response for known and unknown emails to prevent account enumeration. Successful login continues to redirect by the user's assigned role.
