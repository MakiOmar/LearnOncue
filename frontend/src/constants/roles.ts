export const ASSIGNABLE_ROLES = [
  'admin',
  'teacher',
  'student',
] as const

export type AssignableRole = (typeof ASSIGNABLE_ROLES)[number]
