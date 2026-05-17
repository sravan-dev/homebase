# Homebase - Electrical Shop App

## Setup

### Backend (PHP/SQLite)

1. Upload `/login` folder to your web server
2. Set correct permissions: `chmod 755 login/db/ login/uploads/`
3. Access admin: `http://yourdomain.com/login/admin/`
   - Username: `admin`
   - Password: `admin123`
4. Change password immediately in Settings

### Flutter App

1. Edit `lib/config/api_config.dart`:
   - Set `baseUrl` to your domain
   - Set `whatsappNumber` to shop WhatsApp

2. Run:
```bash
flutter pub get
flutter run
```

### App Structure
```
lib/
  main.dart
  config/        - API URL, theme colors
  models/        - Data models
  screens/       - App screens
  widgets/       - Reusable widgets
  services/      - API calls
  providers/     - State management

login/
  api.php        - Mobile API
  config.php     - DB setup & init
  admin/         - AdminLTE dashboard
  uploads/       - Images
  db/            - SQLite database
```

### Admin Credentials
- URL: `http://yourdomain.com/login/admin/`
- Username: `admin`
- Password: `admin123`
