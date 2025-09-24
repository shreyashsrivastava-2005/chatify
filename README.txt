Real-Time Chat App (PHP + MySQL) - Simple version (Polling)
---------------------------------------------------------
How to use:
1. Put this folder inside your XAMPP htdocs (or point Apache root to this folder).
2. Import the SQL file 'schema.sql' into phpMyAdmin to create the database and tables.
3. Update config/db.php if your MySQL username/password is different.
4. Open browser and go to http://localhost/chat_app_project/ (index.php)
5. Register or login. After login you'll be taken to chat.php.

Notes:
- This version uses AJAX polling (every 2 seconds). For true real-time, integrate Ratchet WebSocket.
- All AJAX endpoints return JSON and are tolerant of errors to avoid breaking the UI.


profile Update krna h
Update shi se kaam nhi kr rha 


composer install krna pdega then we can use Ratchet library.