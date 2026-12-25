export const ASSIGNABLE_ROLES = [
  'admin',
  'teacher',
  'student',
  'parent',
  'school_admin',
  'school_teacher',
  'school_student',
  'platform_admin',
  'content_moderator',
  'support_staff',
] as const

export type AssignableRole = (typeof ASSIGNABLE_ROLES)[number]
