# LearnOnCue Frontend

A modern Vue 3 educational platform frontend built with TypeScript, Tailwind CSS, and Pinia.

## 🚀 Quick Start

### Prerequisites
- Node.js 18+ 
- npm or yarn
- Laravel backend running on `http://localhost:8000` (start with `backend\xampp-serve.bat` on XAMPP)

### Installation
```bash
# Install dependencies
npm install

# Start development server
npm run dev
```

The application will be available at `http://localhost:5173`

## 🏗️ Project Structure

```
src/
├── assets/          # Static assets and global styles
├── components/      # Reusable Vue components
├── layouts/         # Layout components for different user roles
├── router/          # Vue Router configuration
├── services/        # API service modules
├── stores/          # Pinia stores (auth, etc.)
└── views/           # Page components
    ├── admin/       # Admin-specific views
    ├── teacher/     # Teacher-specific views
    └── student/     # Student-specific views
```

## 👥 User Roles & Access

### Admin
- **Dashboard**: `/admin/dashboard`
- **Users**: `/admin/users`
- **Educational Stages**: `/admin/educational-stages`
- **Subjects**: `/admin/subjects`
- **Content**: `/admin/content`

### Teacher
- **Dashboard**: `/teacher/dashboard`
- **My Subjects**: `/teacher/subjects`
- **My Content**: `/teacher/content`
- **My Students**: `/teacher/students`

### Student
- **Dashboard**: `/student/dashboard`
- **My Subjects**: `/student/subjects`
- **Learning Content**: `/student/content`
- **My Progress**: `/student/progress`

## 🔐 Authentication

### Demo Credentials

#### Admin
- Email: `admin@learnoncue.com`
- Password: `password`

#### Teacher
- Email: `teacher@learnoncue.com`
- Password: `password`

#### Student
- Email: `student@learnoncue.com`
- Password: `password`

### Features
- Login/Register
- Password Reset
- Role-based Access Control
- Persistent Authentication
- Profile Management

## 🎨 Design System

### Colors
- **Primary**: Blue (#2563eb)
- **Secondary**: Gray (#64748b)
- **Success**: Green (#16a34a)
- **Warning**: Yellow (#ca8a04)
- **Error**: Red (#dc2626)

### Components
- `.btn-primary` - Primary action buttons
- `.btn-secondary` - Secondary action buttons
- `.btn-outline` - Outline buttons
- `.input-field` - Form input fields
- `.card` - Content containers

## 🔧 Development

### Available Scripts
```bash
# Development server
npm run dev

# Build for production
npm run build

# Preview production build
npm run preview

# Lint code
npm run lint

# Format code
npm run format
```

### Environment Variables
Create a `.env` file in the frontend directory:
```env
VITE_API_URL=http://localhost:8000/api
```

### API Integration
The frontend communicates with the Laravel backend through RESTful APIs:

- **Auth**: `/api/login`, `/api/register`, `/api/logout`
- **Dashboard**: `/api/dashboard/admin-stats`, `/api/dashboard/teacher-stats`
- **Users**: `/api/users`
- **Subjects**: `/api/subjects`
- **Content**: `/api/content`
- **Educational Stages**: `/api/educational-stages`

## 🚀 Deployment

### Build for Production
```bash
npm run build
```

The built files will be in the `dist/` directory.

### Environment Setup
Make sure to set the correct `VITE_API_URL` for your production backend.

## 🔄 State Management

### Pinia Stores
- **Auth Store**: Handles authentication, user data, and role management
- **Future Stores**: Will be added for subjects, content, and other features

### Key Features
- Persistent authentication
- Role-based access control
- Automatic token management
- Error handling

## 🎯 Next Steps

### Immediate Tasks
1. ✅ Basic authentication and routing
2. ✅ Role-based layouts and navigation
3. ✅ Dashboard placeholders
4. 🔄 Connect to Laravel backend APIs
5. 🔄 Implement CRUD operations for all modules
6. 🔄 Add real-time features
7. 🔄 Implement RTL support for Arabic

### Future Enhancements
- Real-time notifications
- File upload functionality
- Advanced search and filtering
- Mobile app development
- Offline support
- Analytics and reporting

## 🐛 Troubleshooting

### Common Issues

#### Backend Connection
If you see API errors, make sure:
1. Laravel backend is running on `http://localhost:8000`
2. CORS is properly configured in Laravel
3. API routes are accessible

#### Authentication Issues
1. Clear browser localStorage
2. Check if tokens are being stored correctly
3. Verify API responses

#### Build Issues
1. Clear node_modules and reinstall: `rm -rf node_modules && npm install`
2. Clear build cache: `npm run build --force`

## 📝 Contributing

1. Follow the existing code style
2. Use TypeScript for all new code
3. Add proper error handling
4. Test your changes thoroughly
5. Update documentation as needed

## 📄 License

This project is part of the LearnOnCue educational platform.
