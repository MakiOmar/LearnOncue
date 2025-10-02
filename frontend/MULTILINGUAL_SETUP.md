# Multilingual Setup for LearnOnCue

This document explains the multilingual implementation in the LearnOnCue frontend application.

## Overview

The application supports two languages:
- **English (en)** - Left-to-Right (LTR)
- **Arabic (ar)** - Right-to-Left (RTL)

## Implementation Details

### 1. Vue I18n Configuration

The internationalization is handled by Vue I18n v9 with the following setup:

- **Configuration File**: `src/i18n/index.ts`
- **Translation Files**: 
  - `src/i18n/locales/en.json` (English)
  - `src/i18n/locales/ar.json` (Arabic)
- **Composable**: `src/composables/useLanguage.ts`
- **Component**: `src/components/LanguageSwitcher.vue`

### 2. Key Features

#### Language Switching
- Users can switch between English and Arabic using the language switcher component
- Language preference is stored in localStorage
- Automatic RTL/LTR layout switching
- Document direction and language attributes are updated automatically

#### RTL Support
- Complete RTL layout support for Arabic
- Automatic text alignment, margins, padding, and border adjustments
- RTL-aware flexbox and grid layouts
- Arabic font support (Cairo font family)

#### Translation System
- Comprehensive translation keys for all UI elements
- Support for dynamic content translation
- Fallback to English for missing translations

### 3. Usage

#### In Templates
```vue
<template>
  <!-- Basic translation -->
  <h1>{{ $t('common.welcome') }}</h1>
  
  <!-- With parameters -->
  <p>{{ $t('validation.min_length', { min: 8 }) }}</p>
  
  <!-- RTL-aware classes -->
  <div :class="{ 'text-right': isRTL, 'text-left': !isRTL }">
    {{ $t('navigation.dashboard') }}
  </div>
</template>
```

#### In Scripts
```vue
<script setup>
import { useI18n } from 'vue-i18n'
import { useLanguage } from '@/composables/useLanguage'

const { t } = useI18n()
const { isRTL, changeLanguage } = useLanguage()

// Translate text
const message = t('auth.login_success')

// Change language
const switchToArabic = () => {
  changeLanguage('ar')
}
</script>
```

#### Language Switcher Component
```vue
<template>
  <LanguageSwitcher />
</template>

<script setup>
import LanguageSwitcher from '@/components/LanguageSwitcher.vue'
</script>
```

### 4. Translation Keys Structure

The translation files are organized into logical sections:

```json
{
  "common": {
    "loading": "Loading...",
    "save": "Save",
    "cancel": "Cancel"
  },
  "auth": {
    "login": "Login",
    "register": "Register",
    "logout": "Logout"
  },
  "navigation": {
    "dashboard": "Dashboard",
    "users": "Users",
    "content": "Content"
  },
  "roles": {
    "admin": "Admin",
    "teacher": "Teacher",
    "student": "Student"
  }
}
```

### 5. RTL Support Classes

The `useLanguage` composable provides utility functions for RTL-aware styling:

```javascript
const {
  getTextAlignClass,
  getFloatClass,
  getMarginClass,
  getPaddingClass,
  getBorderClass,
  getSpaceClass,
  getFlexOrderClass
} = useLanguage()

// Usage
<div :class="getTextAlignClass()">Content</div>
<div :class="getFlexOrderClass()">Flex Container</div>
```

### 6. CSS RTL Support

The application includes comprehensive RTL CSS support:

- Automatic direction switching for RTL languages
- RTL-aware spacing and layout utilities
- Arabic font support
- Form input RTL support
- Button and component RTL support

### 7. Adding New Languages

To add a new language:

1. **Add locale configuration** in `src/i18n/index.ts`:
```typescript
export const locales: Record<Locale, { name: string; nativeName: string; dir: 'ltr' | 'rtl' }> = {
  en: { name: 'English', nativeName: 'English', dir: 'ltr' },
  ar: { name: 'Arabic', nativeName: 'العربية', dir: 'rtl' },
  fr: { name: 'French', nativeName: 'Français', dir: 'ltr' } // New language
}
```

2. **Create translation file** `src/i18n/locales/fr.json`

3. **Import and add to i18n configuration**:
```typescript
import fr from './locales/fr.json'

export const i18n = createI18n({
  messages: {
    en,
    ar,
    fr // Add new language
  }
})
```

4. **Update TypeScript types**:
```typescript
export type Locale = 'en' | 'ar' | 'fr'
```

### 8. Best Practices

#### Translation Keys
- Use descriptive, hierarchical keys
- Keep keys consistent across languages
- Use parameters for dynamic content
- Provide fallback translations

#### RTL Support
- Always test both LTR and RTL layouts
- Use the `useLanguage` composable utilities
- Avoid hardcoded directional classes
- Test with actual Arabic content

#### Performance
- Lazy load translation files for large applications
- Use translation key prefixes for better organization
- Consider code splitting for different language sets

### 9. Testing

To test the multilingual setup:

1. **Start the development server**:
```bash
npm run dev
```

2. **Test language switching**:
   - Click the language switcher in the top-right corner
   - Verify RTL layout for Arabic
   - Check that all text is translated

3. **Test RTL layout**:
   - Switch to Arabic
   - Verify text alignment, navigation, and form elements
   - Check that icons and spacing are correct

4. **Test persistence**:
   - Switch language
   - Refresh the page
   - Verify language preference is maintained

### 10. Troubleshooting

#### Common Issues

1. **Translation not showing**:
   - Check that the translation key exists in both language files
   - Verify the key path is correct
   - Check for typos in translation keys

2. **RTL layout not working**:
   - Ensure the `dir` attribute is set correctly
   - Check that RTL CSS classes are applied
   - Verify Arabic font is loaded

3. **Language not persisting**:
   - Check localStorage for the 'locale' key
   - Verify the `setLocale` function is working
   - Check browser console for errors

#### Debug Tools

- Use Vue DevTools to inspect i18n state
- Check browser localStorage for language preference
- Use browser dev tools to inspect RTL attributes
- Test with different browsers for compatibility

## Conclusion

The multilingual setup provides a robust foundation for internationalizing the LearnOnCue application. The implementation supports both English and Arabic with full RTL support, making it suitable for the Egyptian market while maintaining the flexibility to add more languages in the future. 