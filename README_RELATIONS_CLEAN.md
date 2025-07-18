# LearnOnCue - System Relations & Architecture Overview

## Introduction

This document provides a comprehensive overview of the LearnOnCue educational platform's system architecture, user roles, relationships, and data organization. It explains how different components interact to create a complete educational ecosystem.

## User Role System

### User Types & Permissions

The platform supports multiple user types, each with specific capabilities:

**Individual Users:**
- **Students**: Can purchase and access educational content, take quizzes, track progress
- **Teachers**: Can create and manage educational content, view student analytics
- **Parents**: Can monitor their children's progress and make purchases on their behalf

**School-Based Users:**
- **School Admins**: Manage school accounts, teachers, students, and school-specific content
- **School Teachers**: Create content for their school, manage assigned classes
- **School Students**: Access school-specific content and participate in virtual classes

**Platform Management:**
- **Platform Admins**: Manage the entire platform, assign content, register users, manage relationships
- **Content Moderators**: Review and approve content quality
- **Support Staff**: Provide customer service and technical support

### Access Control Matrix

| Feature | Student | Teacher | Parent | School Admin | School Teacher | School Student | Platform Admin | Moderator | Support |
|---------|---------|---------|---------|-------------|----------------|----------------|----------------|-----------|---------|
| View Lessons | ✅ (Purchased) | ✅ (Own) | ❌ | ✅ (School) | ✅ (School) | ✅ (School) | ✅ (All) | ✅ (All) | ❌ |
| Create Content | ❌ | ✅ | ❌ | ✅ (School) | ✅ (School) | ❌ | ✅ | ❌ | ❌ |
| Purchase Content | ✅ | ❌ | ✅ (For Child) | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Moderate Content | ❌ | ❌ | ❌ | ✅ (School) | ❌ | ❌ | ✅ | ✅ | ❌ |
| Manage Users | ❌ | ❌ | ❌ | ✅ (School) | ❌ | ❌ | ✅ | ❌ | Limited |
| View Analytics | ❌ | ✅ (Own) | ✅ (Child) | ✅ (School) | ✅ (School) | ✅ (Own) | ✅ (All) | ✅ (Content) | ❌ |
| Manage School | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ |
| Assign Content | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ |
| Register Users | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ |
| Manage Relations | ❌ | ❌ | ❌ | ✅ (School) | ❌ | ❌ | ✅ | ❌ | ❌ |

## Educational Structure

### School Types & Teaching Languages

The platform supports three main school categories:

**International Schools** (With Curriculum Categorization):
- American Curriculum (English)
- British Curriculum (English)
- French Curriculum (French)
- German Curriculum (German)
- IB Curriculum (English/French)

**National Schools** (Arabic):
- All Arabic-based schools following Egyptian national curriculum

**Official Language Schools**:
- Schools focused on foreign language instruction

### Educational Stages (K-12)

**Kindergarten:**
- KG1 (Ages 3-4)
- KG2 (Ages 4-5)

**Primary School** (Semester-based):
- Grade 1-6 (Ages 6-12)
- Each grade has First and Second semesters

**Preparatory School** (Semester-based):
- 1st, 2nd, 3rd Prep Stages (Ages 12-15)
- Each stage has First and Second semesters

**Secondary School:**
- 1st Secondary Stage (Ages 15-16) - Semester-based
- 2nd & 3rd Secondary Stages (Ages 16-18) - Path-based
  - Scientific Path
  - Literature Path

### Subject Categories

**Core Subjects** (All Stages):
- Mathematics, Arabic Language, English Language, Science, Social Studies

**Additional Subjects** (All Stages):
- Islamic Studies, Computer Science, Art & Music, Physical Education

**Scientific Path Subjects** (2nd & 3rd Secondary):
- Physics, Chemistry, Biology, Advanced Mathematics, Computer Science

**Literature Path Subjects** (2nd & 3rd Secondary):
- Arabic Literature, English Literature, History, Geography, Philosophy, Economics

### University Structure (Future Extension)

**Faculty-Based Organization:**
- Engineering, Medicine, Business, Arts faculties
- Each faculty has departments and year levels
- Specialized subjects for each department

## System Relationships

### User-Educational Stage Relationships

**Student Flow:**
- Students register and select their educational stage
- For semester-based stages: Students are assigned to specific semesters
- For path-based stages: Students choose Scientific or Literature path
- Students are enrolled in subjects appropriate for their stage/semester/path

**Teacher Flow:**
- Teachers register and declare subjects they can teach
- Teachers specify educational stages and semesters/paths they teach
- Teachers can create content for their assigned subjects and stages

**Parent Flow:**
- Parents register and link to their children's accounts
- Parents can monitor children's progress and make purchases

### School Management Relationships

**School Type Hierarchy:**
- School Type determines teaching language and curriculum approach
- Schools are categorized by type (International, National, Official Language)
- Content is filtered by school type and teaching language

**School Admin Management:**
- School Admins manage their school's teachers, students, and classes
- They can create and moderate school-specific content
- They manage virtual classrooms and student enrollments

**School Teacher Management:**
- Teachers are assigned to schools with specific teaching languages
- They create content in their assigned language
- They manage virtual classes and student progress

**School Student Management:**
- Students are enrolled in schools with preferred language settings
- They access content appropriate for their school type and language
- They participate in virtual classes with their assigned teachers

### Content Organization

**Content by Educational Stage:**
- Kindergarten content (no semesters)
- Primary/Prep/1st Secondary content (semester-based)
- 2nd/3rd Secondary content (path-based)

**Content by School Type:**
- International school content (curriculum-specific)
- National school content (Arabic-based)
- Official language school content (language-focused)

**Content by Teaching Language:**
- Content is tagged with teaching language
- Students see content in their school's teaching language
- Teachers create content in their assigned language

### Access Control System

**Student Access Rules:**
- Students can only access content for their educational stage
- Semester-based students access content for their current semester
- Path-based students access content for their chosen path
- Students can only access purchased content

**Teacher Access Rules:**
- Teachers can only manage their own content
- Teachers can only create content for subjects and stages they teach
- Teachers can view students who purchased their content

**School Access Rules:**
- School students access content specific to their school
- School teachers manage content for their school only
- School admins oversee all school-specific operations

## Platform Admin Capabilities

### Content Management
- Assign specific lessons to individual students
- Assign complete subjects to students
- Create content access records for special cases
- Track all content assignments with reasons

### User Registration
- Register new teachers, students, and schools
- Set up user accounts with appropriate roles
- Record registration reasons and types
- Manage user relationships and assignments

### Relationship Management
- Assign teachers to schools
- Assign students to schools
- Link parents to students
- Assign teachers to educational stages
- Track all relationship changes with audit trail

## Data Organization Principles

### Hierarchical Structure
- **K-12**: Educational Stages → Semesters/Paths → Subjects → Content
- **University**: Universities → Faculties → Departments → University Stages → University Subjects → Content

### Multi-Tenant Architecture
- Each school operates independently
- School-specific content and user management
- Shared platform infrastructure
- Subscription-based access control

### Language Support
- Multilingual content (Arabic/English)
- Teaching language categorization
- School type-based language filtering
- RTL support for Arabic content

## Scalability Features

### Current System
- **K-12 Semester Management**: Primary, Prep, 1st Secondary semesters
- **K-12 Path Management**: 2nd & 3rd Secondary scientific/literature paths
- **Flexible Subject Assignment**: Subjects can be semester-specific or path-specific

### School Management
- **Multi-tenant school accounts** with subscription plans
- **School type classification**: International, National, and Official Language Schools
- **Teaching language support**: Content and user management by teaching language
- **School class management**: Virtual classrooms with teacher-student assignments
- **School content isolation**: School-specific content and user management

### Platform Admin Management
- **Comprehensive user and content management** capabilities
- **Admin content assignment**: Manual lesson and subject assignment to students
- **Admin user registration**: Direct user registration for teachers, students, and schools
- **Admin relation management**: Management of user relationships and assignments

### Future Extensions
- **University support**: Faculty-based organization with departments and year levels
- **Multiple universities**: Support for multiple educational institutions
- **Credit hour management**: University-specific academic tracking
- **Semester-based organization**: University academic calendar support

## Business Benefits

### Revenue Generation
- Individual content purchases
- School subscription plans
- Premium features and content
- Multi-language content monetization

### Market Expansion
- Support for different school types
- International school partnerships
- Government school programs
- Language school collaborations

### User Experience
- Personalized content delivery
- School-specific interfaces
- Language-appropriate content
- Progress tracking and analytics

### Scalability
- Multi-tenant architecture
- Flexible content organization
- Extensible user roles
- Future university support

## Conclusion

The LearnOnCue platform creates a comprehensive educational ecosystem that supports:

1. **Individual Learning**: Students can purchase and access content independently
2. **School Management**: Complete school administration and virtual classroom support
3. **Multi-Language Support**: Content delivery in appropriate teaching languages
4. **Flexible Organization**: Support for different educational structures and curricula
5. **Scalable Architecture**: Growth from K-12 to university-level education
6. **Comprehensive Management**: Platform admin capabilities for special cases and partnerships

This architecture ensures the platform can serve diverse educational needs while maintaining data integrity, proper access control, and excellent user experience across all user types and educational contexts. 