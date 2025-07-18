# LearnOnCue - Database Relations & User Role Management

## Overview

This document explains the complex relationships between users, content, educational stages, subjects, and lessons in the LearnOnCue educational platform. Understanding these relationships is crucial for proper database design and user experience implementation.

## User Role Hierarchy

### 1. User Roles & Permissions

```
User Roles:
├── Student (Basic User)
├── Teacher (Content Creator)
├── Parent/Guardian (Oversight Role)
├── School Admin (School Management)
├── School Teacher (School-Assigned Teacher)
├── School Student (School-Enrolled Student)
├── Platform Admin (Platform Management)
├── Content Moderator (Quality Assurance)
└── Support Staff (Customer Service)
```

### 2. Role-Based Access Matrix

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

## Educational Structure Hierarchy

### 1. School Types & Teaching Languages

```
School Types:
├── International Schools
│   ├── American Curriculum (English)
│   ├── British Curriculum (English)
│   ├── French Curriculum (French)
│   ├── German Curriculum (German)
│   └── IB Curriculum (English/French)
├── National Schools (Arabic)
└── Official Language Schools
```

### 2. Educational Stages (K-12)

```
Educational Stages:
├── Kindergarten
│   ├── KG1 (Ages 3-4)
│   └── KG2 (Ages 4-5)
├── Primary School
│   ├── Grade 1 (Ages 6-7)
│   │   ├── First Semester
│   │   └── Second Semester
│   ├── Grade 2 (Ages 7-8)
│   │   ├── First Semester
│   │   └── Second Semester
│   ├── Grade 3 (Ages 8-9)
│   │   ├── First Semester
│   │   └── Second Semester
│   ├── Grade 4 (Ages 9-10)
│   │   ├── First Semester
│   │   └── Second Semester
│   ├── Grade 5 (Ages 10-11)
│   │   ├── First Semester
│   │   └── Second Semester
│   └── Grade 6 (Ages 11-12)
│       ├── First Semester
│       └── Second Semester
├── Preparatory School
│   ├── 1st Prep Stage (Ages 12-13)
│   │   ├── First Semester
│   │   └── Second Semester
│   ├── 2nd Prep Stage (Ages 13-14)
│   │   ├── First Semester
│   │   └── Second Semester
│   └── 3rd Prep Stage (Ages 14-15)
│       ├── First Semester
│       └── Second Semester
└── Secondary School
    ├── 1st Secondary Stage (Ages 15-16)
    │   ├── First Semester
    │   └── Second Semester
    ├── 2nd Secondary Stage (Ages 16-17)
    │   ├── Scientific Path
    │   └── Literature Path
    └── 3rd Secondary Stage (Ages 17-18)
        ├── Scientific Path
        └── Literature Path
```

### 3. University Structure (Future Extension)

```
University Structure:
├── Faculty of Engineering
│   ├── 1st Year
│   │   ├── Computer Engineering
│   │   ├── Electrical Engineering
│   │   ├── Mechanical Engineering
│   │   └── Civil Engineering
│   ├── 2nd Year
│   │   ├── Computer Engineering
│   │   ├── Electrical Engineering
│   │   ├── Mechanical Engineering
│   │   └── Civil Engineering
│   ├── 3rd Year
│   │   ├── Computer Engineering
│   │   ├── Electrical Engineering
│   │   ├── Mechanical Engineering
│   │   └── Civil Engineering
│   └── 4th Year
│       ├── Computer Engineering
│       ├── Electrical Engineering
│       ├── Mechanical Engineering
│       └── Civil Engineering
├── Faculty of Medicine
│   ├── 1st Year
│   ├── 2nd Year
│   ├── 3rd Year
│   ├── 4th Year
│   ├── 5th Year
│   └── 6th Year
├── Faculty of Business
│   ├── 1st Year
│   │   ├── Accounting
│   │   ├── Finance
│   │   ├── Marketing
│   │   └── Management
│   ├── 2nd Year
│   ├── 3rd Year
│   └── 4th Year
└── Faculty of Arts
    ├── 1st Year
    │   ├── Arabic Literature
    │   ├── English Literature
    │   ├── History
    │   └── Philosophy
    ├── 2nd Year
    ├── 3rd Year
    └── 4th Year
```

### 3. Subject Categories

```
Subjects:
├── Core Subjects (All Stages)
│   ├── Mathematics
│   ├── Arabic Language
│   ├── English Language
│   ├── Science
│   └── Social Studies
├── Additional Subjects (All Stages)
│   ├── Islamic Studies
│   ├── Computer Science
│   ├── Art & Music
│   └── Physical Education
├── Scientific Path Subjects (2nd & 3rd Secondary)
│   ├── Physics
│   ├── Chemistry
│   ├── Biology
│   ├── Advanced Mathematics
│   └── Computer Science
└── Literature Path Subjects (2nd & 3rd Secondary)
    ├── Arabic Literature
    ├── English Literature
    ├── History
    ├── Geography
    ├── Philosophy
    └── Economics
```

### 4. University Subject Categories (Future Extension)

```
University Subjects:
├── Engineering Subjects
│   ├── Mathematics & Physics
│   ├── Programming & Software
│   ├── Electronics & Circuits
│   ├── Mechanics & Materials
│   └── Design & Architecture
├── Medical Subjects
│   ├── Basic Sciences
│   ├── Clinical Medicine
│   ├── Surgery
│   ├── Pediatrics
│   └── Specialized Medicine
├── Business Subjects
│   ├── Accounting & Finance
│   ├── Marketing & Sales
│   ├── Management & Leadership
│   ├── Economics & Statistics
│   └── Business Law
└── Arts & Humanities
    ├── Literature & Languages
    ├── History & Philosophy
    ├── Social Sciences
    ├── Fine Arts
    └── Media & Communication
```

## Database Relations Design

### 1. Core Tables Structure

```sql
-- Users and Roles
users (
    id, name, email, role, language_preference, 
    educational_stage_id, school_id, created_at, updated_at
)

user_roles (
    id, name, permissions, created_at
)

-- School Management (Future Extension)
school_types (
    id, name, name_ar, name_en, category, teaching_language,
    description_ar, description_en, is_active, created_at
)

schools (
    id, name, name_ar, name_en, address, phone, email,
    website, logo_url, school_type_id, subscription_plan, is_active,
    max_teachers, max_students, created_at, updated_at
)

school_subscriptions (
    id, school_id, plan_name, start_date, end_date,
    max_teachers, max_students, features, status, created_at
)

school_departments (
    id, school_id, name, name_ar, name_en,
    description_ar, description_en, is_active, created_at
)

-- Educational Structure (K-12)
educational_stages (
    id, name, name_ar, name_en, age_min, age_max, 
    sort_order, is_active, education_type, created_at
)

semesters (
    id, name, name_ar, name_en, educational_stage_id,
    semester_number, is_active, created_at
)

educational_paths (
    id, name, name_ar, name_en, educational_stage_id,
    path_type, is_active, created_at
)

subjects (
    id, name, name_ar, name_en, category, 
    educational_stage_id, semester_id, path_id, sort_order, is_active, created_at
)

subject_grades (
    id, subject_id, educational_stage_id, semester_id, path_id,
    is_required, sort_order, created_at
)

-- University Structure (Future Extension)
faculties (
    id, name, name_ar, name_en, university_id,
    description_ar, description_en, is_active, created_at
)

university_stages (
    id, name, name_ar, name_en, faculty_id,
    year_level, semester, is_active, created_at
)

departments (
    id, name, name_ar, name_en, faculty_id,
    description_ar, description_en, is_active, created_at
)

university_subjects (
    id, name, name_ar, name_en, category,
    faculty_id, department_id, university_stage_id,
    credit_hours, is_required, is_active, created_at
)

-- Content Management
content (
    id, title_ar, title_en, description_ar, description_en,
    video_url, hosting_type, hosting_provider, subject_id,
    educational_stage_id, semester_id, path_id, teacher_id, school_id, 
    teaching_language, status, duration, thumbnail_url, education_type, 
    created_at, updated_at
)

content_topics (
    id, content_id, topic_name_ar, topic_name_en,
    sort_order, created_at
)

-- User Relationships
user_educational_stages (
    id, user_id, educational_stage_id, 
    is_current, is_teaching, created_at
)

user_semesters (
    id, user_id, semester_id, is_current, created_at
)

user_educational_paths (
    id, user_id, path_id, is_current, created_at
)

user_subjects (
    id, user_id, subject_id, proficiency_level,
    is_teaching, created_at
)

-- School User Relationships (Future Extension)
school_teachers (
    id, school_id, user_id, department_id, hire_date,
    teaching_language, is_active, permissions, created_at
)

school_students (
    id, school_id, user_id, enrollment_date, graduation_date,
    preferred_language, is_active, parent_id, created_at
)

school_classes (
    id, school_id, name, name_ar, name_en, educational_stage_id,
    semester_id, path_id, teacher_id, teaching_language, max_students, 
    is_active, created_at
)

school_class_enrollments (
    id, class_id, student_id, enrollment_date, is_active, created_at
)

-- University User Relationships (Future Extension)
user_faculties (
    id, user_id, faculty_id, department_id,
    university_stage_id, enrollment_year, is_current,
    is_teaching, created_at
)

user_university_subjects (
    id, user_id, university_subject_id, proficiency_level,
    is_teaching, created_at
)

-- Access Control
content_access (
    id, user_id, content_id, access_type, 
    assigned_by, expires_at, created_at
)

purchases (
    id, user_id, content_id, amount, status,
    payment_method, created_at
)

-- Platform Admin Management (Future Extension)
admin_content_assignments (
    id, admin_id, user_id, content_id, assignment_type,
    assignment_reason, expires_at, created_at
)

admin_subject_assignments (
    id, admin_id, user_id, subject_id, assignment_type,
    assignment_reason, expires_at, created_at
)

admin_user_registrations (
    id, admin_id, user_id, registration_type, 
    registration_reason, created_at
)

admin_relation_management (
    id, admin_id, user_id, relation_type, relation_target_id,
    action_type, reason, created_at
)
```

### 2. Relationship Diagrams

#### User-Educational Stage Relationships

```
Student Relationships:
Student (User) → User Educational Stages → Educational Stage
Student (User) → User Semesters → Semesters → Educational Stage
Student (User) → User Educational Paths → Educational Paths → Educational Stage
Student (User) → User Subjects → Subjects → Educational Stage → Semester/Path
Student (User) → Content Access → Content → Subject → Educational Stage

Teacher Relationships:
Teacher (User) → User Subjects → Subjects → Educational Stage → Semester/Path
Teacher (User) → User Educational Stages → Educational Stage
Teacher (User) → User Semesters → Semesters → Educational Stage
Teacher (User) → User Educational Paths → Educational Paths → Educational Stage
Teacher (User) → Content → Subject → Educational Stage

Parent Relationships:
Parent (User) → Children (Students) → User Educational Stages → Educational Stage
```

#### School Management Relationships (Future Extension)

```
School Type Relationships:
School Type → Schools → School Teachers → Teachers
School Type → Schools → School Students → Students
School Type → Schools → School Classes → Classes
School Type → Content → Teaching Language → Content

School Admin Relationships:
School Admin (User) → School → School Type → Teaching Language
School Admin (User) → School → School Teachers → Teachers
School Admin (User) → School → School Students → Students
School Admin (User) → School → School Classes → Classes
School Admin (User) → School → Content → School Content

School Teacher Relationships:
School Teacher (User) → School Teachers → School → School Type → Teaching Language
School Teacher (User) → School Teachers → School → School Classes
School Teacher (User) → School Teachers → School → School Students
School Teacher (User) → Content → School → School Content

School Student Relationships:
School Student (User) → School Students → School → School Type → Teaching Language
School Student (User) → School Students → School → School Classes
School Student (User) → School Students → School → School Teachers
School Student (User) → Content Access → Content → School → School Content

School Class Relationships:
School Class → School → School Type → Teaching Language
School Class → School → School Teachers → Teachers
School Class → School Class Enrollments → School Students → Students
School Class → Educational Stage → Semester/Path → Subjects → Content
```

#### Platform Admin Management Relationships (Future Extension)

```
Platform Admin Relationships:
Platform Admin (User) → Admin Content Assignments → Users → Content
Platform Admin (User) → Admin Subject Assignments → Users → Subjects
Platform Admin (User) → Admin User Registrations → Users
Platform Admin (User) → Admin Relation Management → Users → Relations

Content Assignment Flow:
Platform Admin → Admin Content Assignments → Content Access → User → Content

Subject Assignment Flow:
Platform Admin → Admin Subject Assignments → User Subjects → User → Subject

User Registration Flow:
Platform Admin → Admin User Registrations → Users → User Roles

Relation Management Flow:
Platform Admin → Admin Relation Management → User Relations → Users
```

#### University User Relationships (Future Extension)

```
University Student Relationships:
University Student (User) → User Faculties → Faculty → Department → University Stage
University Student (User) → User University Subjects → University Subject → Faculty → Department
University Student (User) → Content Access → Content → University Subject → Faculty

University Teacher Relationships:
University Teacher (User) → User Faculties → Faculty → Department → University Stage
University Teacher (User) → User University Subjects → University Subject → Faculty → Department
University Teacher (User) → Content → University Subject → Faculty

University Admin Relationships:
University Admin (User) → Faculty Management → Faculty → Department → University Stage
University Admin (User) → Content Moderation → Content → University Subject → Faculty
```

#### Content-Subject-Educational Stage Relationships

```
Content Hierarchy:
Content → Subject → Subject Grades → Educational Stage
Content → Semester → Educational Stage (for semester-based stages)
Content → Educational Path → Educational Stage (for path-based stages)
Content → Content Topics → Content
Content → Teacher → User Subjects → Subject
```

#### University Content Relationships (Future Extension)

```
University Content Hierarchy:
Content → University Subject → Faculty → Department → University Stage
Content → Content Topics → Content
Content → University Teacher → User University Subjects → University Subject
Content → Faculty → Department → University Stage
```

## User Role Specific Relations

### 1. Student Relations

#### **Student Profile Setup**
```sql
-- Student registers and selects educational stage
INSERT INTO users (name, email, role, educational_stage_id) 
VALUES ('Ahmed', 'ahmed@email.com', 'student', 3);

-- For semester-based stages (Primary, Prep, 1st Secondary)
INSERT INTO user_semesters (user_id, semester_id, is_current) 
VALUES (1, 1, true); -- First semester

-- For path-based stages (2nd & 3rd Secondary)
INSERT INTO user_educational_paths (user_id, path_id, is_current) 
VALUES (1, 1, true); -- Scientific path

-- Student is enrolled in subjects for their stage/semester/path
INSERT INTO user_subjects (user_id, subject_id, proficiency_level) 
VALUES (1, 1, 'beginner'), (1, 2, 'beginner'), (1, 3, 'beginner');
```

### 2. University Student Relations (Future Extension)

#### **University Student Profile Setup**
```sql
-- University student registers and selects faculty/department
INSERT INTO users (name, email, role) 
VALUES ('Mariam', 'mariam@university.edu', 'university_student');

-- Student is enrolled in faculty and department
INSERT INTO user_faculties (user_id, faculty_id, department_id, university_stage_id, enrollment_year) 
VALUES (4, 1, 2, 1, 2024);

-- Student is enrolled in university subjects
INSERT INTO user_university_subjects (user_id, university_subject_id, proficiency_level) 
VALUES (4, 1, 'beginner'), (4, 2, 'beginner'), (4, 3, 'beginner');
```

#### **Student Content Access**
```sql
-- Student purchases content
INSERT INTO purchases (user_id, content_id, amount, status) 
VALUES (1, 5, 50.00, 'completed');

-- Student gets access to purchased content
INSERT INTO content_access (user_id, content_id, access_type) 
VALUES (1, 5, 'purchased');
```

#### **Student Learning Path**
```
Student Learning Flow:
1. Student registers → Selects educational stage
2. System assigns default subjects for that stage
3. Student browses available content by subject/stage
4. Student purchases individual lessons or complete subjects
5. Student accesses purchased content
6. Student takes quizzes and tracks progress
```

### 3. Teacher Relations

#### **Teacher Profile Setup**
```sql
-- Teacher registers and declares subjects they teach
INSERT INTO users (name, email, role) 
VALUES ('Dr. Sarah', 'sarah@email.com', 'teacher');

-- Teacher specifies multiple subjects they teach
INSERT INTO user_subjects (user_id, subject_id, is_teaching) 
VALUES (2, 1, true), (2, 4, true), (2, 7, true);

-- Teacher specifies multiple educational stages they teach
INSERT INTO user_educational_stages (user_id, educational_stage_id, is_teaching) 
VALUES (2, 3, true), (2, 4, true), (2, 5, true);
```

### 4. University Teacher Relations (Future Extension)

#### **University Teacher Profile Setup**
```sql
-- University teacher registers and declares faculty/department
INSERT INTO users (name, email, role) 
VALUES ('Prof. Ahmed', 'ahmed@university.edu', 'university_teacher');

-- Teacher specifies faculty and department they teach in
INSERT INTO user_faculties (user_id, faculty_id, department_id, is_teaching) 
VALUES (5, 1, 2, true);

-- Teacher specifies university subjects they teach
INSERT INTO user_university_subjects (user_id, university_subject_id, is_teaching) 
VALUES (5, 1, true), (5, 2, true), (5, 3, true);
```

#### **Teacher Content Creation**
```sql
-- Teacher creates content for any subject and stage they teach
INSERT INTO content (title_ar, title_en, subject_id, educational_stage_id, teacher_id) 
VALUES ('الجبر الأساسي', 'Basic Algebra', 1, 3, 2);

-- Verify teacher can teach this subject and stage
SELECT 1 FROM user_subjects us 
JOIN user_educational_stages ues ON us.user_id = ues.user_id 
WHERE us.user_id = 2 
AND us.subject_id = 1 
AND us.is_teaching = true 
AND ues.educational_stage_id = 3 
AND ues.is_teaching = true;
```

#### **Teacher Student Management**
```
Teacher-Student Flow:
1. Teacher creates content for any subject/stage they teach
2. Students purchase teacher's content
3. Teacher can view students who purchased their content
4. Teacher can communicate with their students
5. Teacher receives payments for content sales
6. Teacher can manage content across multiple subjects and stages
```

### 5. Parent Relations

#### **Parent-Child Setup**
```sql
-- Parent registers and links to child's account
INSERT INTO users (name, email, role) 
VALUES ('Parent Name', 'parent@email.com', 'parent');

-- Parent-child relationship
INSERT INTO parent_child_relations (parent_id, child_id) 
VALUES (3, 1);
```

### 6. School Management Relations (Future Extension)

#### **School Type Setup**
```sql
-- Create international school types (with curriculum categorization)
INSERT INTO school_types (name, name_ar, name_en, category, teaching_language) 
VALUES ('American International', 'مدرسة أمريكية دولية', 'American International', 'international', 'english');

INSERT INTO school_types (name, name_ar, name_en, category, teaching_language) 
VALUES ('British International', 'مدرسة بريطانية دولية', 'British International', 'international', 'english');

INSERT INTO school_types (name, name_ar, name_en, category, teaching_language) 
VALUES ('French International', 'مدرسة فرنسية دولية', 'French International', 'international', 'french');

INSERT INTO school_types (name, name_ar, name_en, category, teaching_language) 
VALUES ('German International', 'مدرسة ألمانية دولية', 'German International', 'international', 'german');

INSERT INTO school_types (name, name_ar, name_en, category, teaching_language) 
VALUES ('IB International', 'مدرسة البكالوريا الدولية', 'IB International', 'international', 'english');

-- Create national school type (Arabic only, no subcategories)
INSERT INTO school_types (name, name_ar, name_en, category, teaching_language) 
VALUES ('National School', 'مدرسة وطنية', 'National School', 'national', 'arabic');

-- Create official language school type (no subcategories)
INSERT INTO school_types (name, name_ar, name_en, category, teaching_language) 
VALUES ('Official Language School', 'مدرسة لغات رسمية', 'Official Language School', 'official_language', 'multiple');
```

#### **School Setup**
```sql
-- School registers on the platform with school type
INSERT INTO schools (name, name_ar, name_en, email, school_type_id, subscription_plan) 
VALUES ('Cairo International School', 'مدرسة القاهرة الدولية', 'Cairo International School', 'admin@cairo-school.edu', 1, 'premium');

-- School subscription
INSERT INTO school_subscriptions (school_id, plan_name, max_teachers, max_students) 
VALUES (1, 'premium', 50, 1000);
```

#### **School Admin Setup**
```sql
-- School admin registers
INSERT INTO users (name, email, role, school_id) 
VALUES ('School Principal', 'principal@cairo-school.edu', 'school_admin', 1);

-- School admin permissions
INSERT INTO school_teachers (school_id, user_id, permissions) 
VALUES (1, 6, 'admin');
```

#### **School Teacher Assignment**
```sql
-- Teacher joins school
INSERT INTO users (name, email, role, school_id) 
VALUES ('Math Teacher', 'math@cairo-school.edu', 'school_teacher', 1);

-- Teacher assigned to school with teaching language
INSERT INTO school_teachers (school_id, user_id, department_id, hire_date, teaching_language) 
VALUES (1, 7, 1, '2024-01-01', 'english');
```

#### **School Student Enrollment**
```sql
-- Student enrolls in school
INSERT INTO users (name, email, role, school_id) 
VALUES ('Student Name', 'student@cairo-school.edu', 'school_student', 1);

-- Student enrollment record with preferred language
INSERT INTO school_students (school_id, user_id, enrollment_date, parent_id, preferred_language) 
VALUES (1, 8, '2024-01-01', 3, 'english');
```

#### **School Class Management**
```sql
-- School creates class with teaching language
INSERT INTO school_classes (school_id, name, educational_stage_id, semester_id, teacher_id, teaching_language) 
VALUES (1, 'Grade 3A', 3, 1, 7, 'english');

-- Student enrolled in class
INSERT INTO school_class_enrollments (class_id, student_id) 
VALUES (1, 8);
```

### 7. Platform Admin Relations (Future Extension)

#### **Platform Admin Content Assignment**
```sql
-- Platform admin assigns specific lesson to student
INSERT INTO admin_content_assignments (admin_id, user_id, content_id, assignment_type, assignment_reason) 
VALUES (1, 8, 5, 'individual_lesson', 'Special access for advanced student');

-- Platform admin assigns full subject to student
INSERT INTO admin_subject_assignments (admin_id, user_id, subject_id, assignment_type, assignment_reason) 
VALUES (1, 8, 3, 'full_subject', 'Complete mathematics course access');

-- Create content access for assigned content
INSERT INTO content_access (user_id, content_id, access_type, assigned_by) 
VALUES (8, 5, 'admin_assigned', 1);
```

#### **Platform Admin User Registration**
```sql
-- Platform admin registers new teacher
INSERT INTO users (name, email, role) 
VALUES ('New Teacher', 'newteacher@email.com', 'teacher');

-- Record admin registration
INSERT INTO admin_user_registrations (admin_id, user_id, registration_type, registration_reason) 
VALUES (1, 9, 'teacher', 'School partnership requirement');

-- Platform admin registers new student
INSERT INTO users (name, email, role, educational_stage_id) 
VALUES ('New Student', 'newstudent@email.com', 'student', 3);

-- Record admin registration
INSERT INTO admin_user_registrations (admin_id, user_id, registration_type, registration_reason) 
VALUES (1, 10, 'student', 'Special enrollment program');

-- Platform admin registers new school
INSERT INTO schools (name, name_ar, name_en, email, subscription_plan) 
VALUES ('New School', 'مدرسة جديدة', 'New School', 'admin@newschool.edu', 'basic');

-- Record admin registration
INSERT INTO admin_user_registrations (admin_id, user_id, registration_type, registration_reason) 
VALUES (1, 11, 'school', 'Educational partnership program');
```

#### **Platform Admin Relation Management**
```sql
-- Platform admin assigns teacher to school
INSERT INTO admin_relation_management (admin_id, user_id, relation_type, relation_target_id, action_type, reason) 
VALUES (1, 7, 'teacher_school', 1, 'assign', 'School expansion');

-- Platform admin assigns student to school
INSERT INTO admin_relation_management (admin_id, user_id, relation_type, relation_target_id, action_type, reason) 
VALUES (1, 8, 'student_school', 1, 'assign', 'School enrollment');

-- Platform admin assigns parent to student
INSERT INTO admin_relation_management (admin_id, user_id, relation_type, relation_target_id, action_type, reason) 
VALUES (1, 3, 'parent_student', 8, 'assign', 'Family account setup');

-- Platform admin assigns teacher to educational stage
INSERT INTO admin_relation_management (admin_id, user_id, relation_type, relation_target_id, action_type, reason) 
VALUES (1, 7, 'teacher_stage', 3, 'assign', 'Curriculum alignment');
```

#### **Platform Admin Content Management Queries**
```sql
-- View all admin content assignments
SELECT u.name, c.title_ar, aca.assignment_type, aca.assignment_reason 
FROM admin_content_assignments aca 
JOIN users u ON aca.user_id = u.id 
JOIN content c ON aca.content_id = c.id 
WHERE aca.admin_id = 1;

-- View all admin subject assignments
SELECT u.name, s.name_ar, asa.assignment_type, asa.assignment_reason 
FROM admin_subject_assignments asa 
JOIN users u ON asa.user_id = u.id 
JOIN subjects s ON asa.subject_id = s.id 
WHERE asa.admin_id = 1;

-- View all admin user registrations
SELECT u.name, u.role, aur.registration_type, aur.registration_reason 
FROM admin_user_registrations aur 
JOIN users u ON aur.user_id = u.id 
WHERE aur.admin_id = 1;

-- View all admin relation changes
SELECT u.name, arm.relation_type, arm.action_type, arm.reason 
FROM admin_relation_management arm 
JOIN users u ON arm.user_id = u.id 
WHERE arm.admin_id = 1;
```

#### **Parent Monitoring**
```sql
-- Parent can view child's educational stage and subjects
SELECT es.name, s.name 
FROM users u 
JOIN user_educational_stages ues ON u.id = ues.user_id 
JOIN educational_stages es ON ues.educational_stage_id = es.id 
JOIN user_subjects us ON u.id = us.user_id 
JOIN subjects s ON us.subject_id = s.id 
WHERE u.id = 1;
```

## Content Organization Relations

### 1. Content by Educational Stage

#### **Kindergarten Content**
```sql
-- KG1 and KG2 content (no semesters)
SELECT c.title_ar, c.title_en, s.name, es.name 
FROM content c 
JOIN subjects s ON c.subject_id = s.id 
JOIN educational_stages es ON c.educational_stage_id = es.id 
WHERE es.name IN ('KG1', 'KG2');
```

#### **Semester-Based Content (Primary, Prep, 1st Secondary)**
```sql
-- Content for specific semester (through subject relationship)
SELECT c.title_ar, c.title_en, s.name, es.name, sem.name 
FROM content c 
JOIN subjects s ON c.subject_id = s.id 
JOIN educational_stages es ON c.educational_stage_id = es.id 
JOIN semesters sem ON s.semester_id = sem.id 
WHERE es.name = 'Grade 3' AND sem.name = 'First Semester';

-- Content for specific semester (direct relationship)
SELECT c.title_ar, c.title_en, s.name, es.name, sem.name 
FROM content c 
JOIN subjects s ON c.subject_id = s.id 
JOIN educational_stages es ON c.educational_stage_id = es.id 
JOIN semesters sem ON c.semester_id = sem.id 
WHERE es.name = 'Grade 3' AND sem.name = 'First Semester';

-- All content for a specific semester across all subjects
SELECT c.title_ar, c.title_en, s.name, es.name 
FROM content c 
JOIN subjects s ON c.subject_id = s.id 
JOIN educational_stages es ON c.educational_stage_id = es.id 
WHERE c.semester_id = 1 AND c.status = 'published';
```

#### **Path-Based Content (2nd & 3rd Secondary)**
```sql
-- Scientific path content (through subject relationship)
SELECT c.title_ar, c.title_en, s.name, es.name, ep.name 
FROM content c 
JOIN subjects s ON c.subject_id = s.id 
JOIN educational_stages es ON c.educational_stage_id = es.id 
JOIN educational_paths ep ON s.path_id = ep.id 
WHERE es.name = '2nd Secondary Stage' AND ep.name = 'Scientific Path';

-- Scientific path content (direct relationship)
SELECT c.title_ar, c.title_en, s.name, es.name, ep.name 
FROM content c 
JOIN subjects s ON c.subject_id = s.id 
JOIN educational_stages es ON c.educational_stage_id = es.id 
JOIN educational_paths ep ON c.path_id = ep.id 
WHERE es.name = '2nd Secondary Stage' AND ep.name = 'Scientific Path';

-- Literature path content (direct relationship)
SELECT c.title_ar, c.title_en, s.name, es.name, ep.name 
FROM content c 
JOIN subjects s ON c.subject_id = s.id 
JOIN educational_stages es ON c.educational_stage_id = es.id 
JOIN educational_paths ep ON c.path_id = ep.id 
WHERE es.name = '3rd Secondary Stage' AND ep.name = 'Literature Path';

-- All content for a specific path across all subjects
SELECT c.title_ar, c.title_en, s.name, es.name 
FROM content c 
JOIN subjects s ON c.subject_id = s.id 
JOIN educational_stages es ON c.educational_stage_id = es.id 
WHERE c.path_id = 1 AND c.status = 'published';
```

### 2. School Content Organization (Future Extension)

#### **School-Based Content**
```sql
-- School-specific content by teaching language
SELECT c.title_ar, c.title_en, s.name, sch.name, c.teaching_language 
FROM content c 
JOIN subjects s ON c.subject_id = s.id 
JOIN schools sch ON c.school_id = sch.id 
WHERE sch.name = 'Cairo International School' AND c.teaching_language = 'english';

-- School teacher content by language
SELECT c.title_ar, c.title_en, s.name, u.name, c.teaching_language 
FROM content c 
JOIN subjects s ON c.subject_id = s.id 
JOIN users u ON c.teacher_id = u.id 
WHERE c.school_id = 1 AND u.role = 'school_teacher' AND c.teaching_language = 'english';

-- Content by school type
SELECT c.title_ar, c.title_en, st.name, st.teaching_language 
FROM content c 
JOIN schools sch ON c.school_id = sch.id 
JOIN school_types st ON sch.school_type_id = st.id 
WHERE st.category = 'international';

-- Content for national schools (Arabic only)
SELECT c.title_ar, c.title_en, st.name, st.teaching_language 
FROM content c 
JOIN schools sch ON c.school_id = sch.id 
JOIN school_types st ON sch.school_type_id = st.id 
WHERE st.category = 'national' AND st.teaching_language = 'arabic';

-- Content for official language schools
SELECT c.title_ar, c.title_en, st.name, st.teaching_language 
FROM content c 
JOIN schools sch ON c.school_id = sch.id 
JOIN school_types st ON sch.school_type_id = st.id 
WHERE st.category = 'official_language';
```

### 3. University Content Organization (Future Extension)

#### **Faculty-Based Content**
```sql
-- Engineering faculty content
SELECT c.title_ar, c.title_en, us.name, f.name 
FROM content c 
JOIN university_subjects us ON c.university_subject_id = us.id 
JOIN faculties f ON us.faculty_id = f.id 
WHERE f.name = 'Faculty of Engineering';

-- Department-based content
SELECT c.title_ar, c.title_en, us.name, d.name 
FROM content c 
JOIN university_subjects us ON c.university_subject_id = us.id 
JOIN departments d ON us.department_id = d.id 
WHERE d.name = 'Computer Engineering';
```

#### **University Stage Content**
```sql
-- 1st year content across all faculties
SELECT c.title_ar, c.title_en, us.name, f.name 
FROM content c 
JOIN university_subjects us ON c.university_subject_id = us.id 
JOIN university_stages ugs ON us.university_stage_id = ugs.id 
JOIN faculties f ON us.faculty_id = f.id 
WHERE ugs.year_level = 1;
```

#### **Primary School Content**
```sql
-- Grades 1-6 content
SELECT c.title_ar, c.title_en, s.name, es.name 
FROM content c 
JOIN subjects s ON c.subject_id = s.id 
JOIN educational_stages es ON c.educational_stage_id = es.id 
WHERE es.name LIKE 'Grade%';
```

#### **Secondary School Content**
```sql
-- Secondary stages content with specialized subjects
SELECT c.title_ar, c.title_en, s.name, es.name 
FROM content c 
JOIN subjects s ON c.subject_id = s.id 
JOIN educational_stages es ON c.educational_stage_id = es.id 
WHERE es.name LIKE '%Secondary%';
```

### 2. Content by Subject

#### **Mathematics Content Structure**
```
Mathematics Content:
├── Kindergarten
│   ├── Numbers and Counting
│   ├── Shapes and Colors
│   └── Basic Patterns
├── Primary School
│   ├── Basic Arithmetic
│   ├── Fractions and Decimals
│   ├── Geometry
│   └── Problem Solving
└── Secondary School
    ├── Algebra
    ├── Geometry
    ├── Trigonometry
    └── Calculus
```

#### **Science Content Structure**
```
Science Content:
├── Kindergarten
│   ├── Basic Science Concepts
│   ├── Nature and Environment
│   └── Simple Experiments
├── Primary School
│   ├── General Science
│   ├── Life Science
│   ├── Physical Science
│   └── Earth Science
└── Secondary School
    ├── Physics
    ├── Chemistry
    ├── Biology
    └── Environmental Science
```

## Access Control Relations

### 1. Content Access Rules

#### **Student Access Rules**
```sql
-- Students can only access content for their educational stage
SELECT c.* FROM content c 
JOIN user_educational_stages ues ON ues.user_id = 1 
WHERE c.educational_stage_id = ues.educational_stage_id 
AND c.status = 'published';

-- Students can only access content for their current semester (Primary, Prep, 1st Secondary)
SELECT c.* FROM content c 
JOIN user_semesters us ON us.user_id = 1 
WHERE c.semester_id = us.semester_id 
AND c.status = 'published';

-- Students can only access content for their educational path (2nd & 3rd Secondary)
SELECT c.* FROM content c 
JOIN user_educational_paths uep ON uep.user_id = 1 
WHERE c.path_id = uep.path_id 
AND c.status = 'published';

-- Students can only access content for their current semester and educational stage
SELECT c.* FROM content c 
JOIN user_semesters us ON us.user_id = 1 
JOIN user_educational_stages ues ON ues.user_id = 1 
WHERE c.semester_id = us.semester_id 
AND c.educational_stage_id = ues.educational_stage_id 
AND c.status = 'published';

-- Students can only access content for their educational path and stage
SELECT c.* FROM content c 
JOIN user_educational_paths uep ON uep.user_id = 1 
JOIN user_educational_stages ues ON ues.user_id = 1 
WHERE c.path_id = uep.path_id 
AND c.educational_stage_id = ues.educational_stage_id 
AND c.status = 'published';

-- Students can only access purchased content
SELECT c.* FROM content c 
JOIN content_access ca ON c.id = ca.content_id 
WHERE ca.user_id = 1 AND ca.access_type = 'purchased';
```

### 2. School Access Rules (Future Extension)

#### **School Student Access Rules**
```sql
-- School students can only access content for their school
SELECT c.* FROM content c 
JOIN school_students ss ON ss.user_id = 8 
WHERE c.school_id = ss.school_id 
AND c.status = 'published';

-- School students can only access content for their class
SELECT c.* FROM content c 
JOIN school_class_enrollments sce ON sce.student_id = 8 
JOIN school_classes sc ON sce.class_id = sc.id 
WHERE c.educational_stage_id = sc.educational_stage_id 
AND c.semester_id = sc.semester_id 
AND c.status = 'published';
```

#### **School Teacher Access Rules**
```sql
-- School teachers can only manage content for their school
SELECT c.* FROM content c 
JOIN school_teachers st ON st.user_id = 7 
WHERE c.school_id = st.school_id 
AND c.teacher_id = 7;

-- School teachers can only view their assigned classes
SELECT sc.* FROM school_classes sc 
JOIN school_teachers st ON st.user_id = 7 
WHERE sc.school_id = st.school_id 
AND sc.teacher_id = 7;
```

### 3. University Access Rules (Future Extension)

#### **University Student Access Rules**
```sql
-- University students can only access content for their faculty/department
SELECT c.* FROM content c 
JOIN user_faculties uf ON uf.user_id = 4 
JOIN university_subjects us ON c.university_subject_id = us.id 
WHERE us.faculty_id = uf.faculty_id 
AND us.department_id = uf.department_id 
AND c.status = 'published';

-- University students can only access content for their year level
SELECT c.* FROM content c 
JOIN user_faculties uf ON uf.user_id = 4 
JOIN university_subjects us ON c.university_subject_id = us.id 
JOIN university_stages ugs ON us.university_stage_id = ugs.id 
WHERE ugs.year_level = uf.university_stage_id 
AND c.status = 'published';
```

#### **Teacher Access Rules**
```sql
-- Teachers can only manage their own content
SELECT c.* FROM content c 
WHERE c.teacher_id = 2;

-- Teachers can view all subjects and stages they teach
SELECT s.name_ar, s.name_en, es.name_ar, es.name_en 
FROM user_subjects us 
JOIN subjects s ON us.subject_id = s.id 
JOIN user_educational_stages ues ON us.user_id = ues.user_id 
JOIN educational_stages es ON ues.educational_stage_id = es.id 
WHERE us.user_id = 2 
AND us.is_teaching = true 
AND ues.is_teaching = true;

-- Teachers can view content by semester they teach
SELECT c.title_ar, c.title_en, s.name, sem.name 
FROM content c 
JOIN subjects s ON c.subject_id = s.id 
JOIN semesters sem ON c.semester_id = sem.id 
WHERE c.teacher_id = 2 
AND c.semester_id IN (
    SELECT semester_id FROM user_semesters 
    WHERE user_id = 2 AND is_teaching = true
);

-- Teachers can view content by educational path they teach
SELECT c.title_ar, c.title_en, s.name, ep.name 
FROM content c 
JOIN subjects s ON c.subject_id = s.id 
JOIN educational_paths ep ON c.path_id = ep.id 
WHERE c.teacher_id = 2 
AND c.path_id IN (
    SELECT path_id FROM user_educational_paths 
    WHERE user_id = 2 AND is_teaching = true
);

-- Teachers can view students who purchased their content
SELECT u.name, p.created_at 
FROM users u 
JOIN purchases p ON u.id = p.user_id 
WHERE p.content_id IN (SELECT id FROM content WHERE teacher_id = 2);
```

### 2. Educational Stage Access

#### **Age-Based Access Control**
```sql
-- Ensure students can only access age-appropriate content
SELECT c.* FROM content c 
JOIN educational_stages es ON c.educational_stage_id = es.id 
JOIN users u ON u.educational_stage_id = es.id 
WHERE u.id = 1 
AND u.age BETWEEN es.age_min AND es.age_max;
```

## Quiz Relations

### 1. Quiz-Content Relationships

```sql
-- Quizzes are linked to specific content
quizzes (
    id, content_id, title_ar, title_en, 
    description_ar, description_en, created_at
)

-- Questions are linked to quizzes
questions (
    id, quiz_id, question_text_ar, question_text_en,
    question_type, options_ar, options_en, 
    correct_answer, created_at
)

-- Student quiz attempts
quiz_attempts (
    id, user_id, quiz_id, score, completed_at
)
```

### 2. Quiz Access Control

```sql
-- Students can only take quizzes for content they have access to
SELECT q.* FROM quizzes q 
JOIN content c ON q.content_id = c.id 
JOIN content_access ca ON c.id = ca.content_id 
WHERE ca.user_id = 1 AND ca.access_type = 'purchased';
```

## Notification Relations

### 1. Notification Targeting

```sql
-- Notifications based on user role and educational stage
notifications (
    id, user_id, type, title_ar, title_en, 
    message_ar, message_en, read_at, created_at
)

-- Example: Notify students about new content in their stage
INSERT INTO notifications (user_id, type, title_ar, title_en) 
SELECT u.id, 'new_content', 'محتوى جديد', 'New Content' 
FROM users u 
JOIN user_educational_stages ues ON u.id = ues.user_id 
WHERE ues.educational_stage_id = 3;
```

## Data Integrity Rules

### 1. Foreign Key Constraints

```sql
-- Ensure referential integrity for K-12
ALTER TABLE users ADD CONSTRAINT fk_user_educational_stage 
FOREIGN KEY (educational_stage_id) REFERENCES educational_stages(id);

ALTER TABLE semesters ADD CONSTRAINT fk_semester_educational_stage 
FOREIGN KEY (educational_stage_id) REFERENCES educational_stages(id);

ALTER TABLE educational_paths ADD CONSTRAINT fk_path_educational_stage 
FOREIGN KEY (educational_stage_id) REFERENCES educational_stages(id);

ALTER TABLE subjects ADD CONSTRAINT fk_subject_educational_stage 
FOREIGN KEY (educational_stage_id) REFERENCES educational_stages(id);

ALTER TABLE subjects ADD CONSTRAINT fk_subject_semester 
FOREIGN KEY (semester_id) REFERENCES semesters(id);

ALTER TABLE subjects ADD CONSTRAINT fk_subject_path 
FOREIGN KEY (path_id) REFERENCES educational_paths(id);

ALTER TABLE content ADD CONSTRAINT fk_content_subject 
FOREIGN KEY (subject_id) REFERENCES subjects(id);

ALTER TABLE content ADD CONSTRAINT fk_content_educational_stage 
FOREIGN KEY (educational_stage_id) REFERENCES educational_stages(id);

ALTER TABLE content ADD CONSTRAINT fk_content_semester 
FOREIGN KEY (semester_id) REFERENCES semesters(id);

ALTER TABLE content ADD CONSTRAINT fk_content_path 
FOREIGN KEY (path_id) REFERENCES educational_paths(id);

ALTER TABLE content ADD CONSTRAINT fk_content_teacher 
FOREIGN KEY (teacher_id) REFERENCES users(id);

ALTER TABLE content_access ADD CONSTRAINT fk_access_user 
FOREIGN KEY (user_id) REFERENCES users(id);

-- School foreign key constraints (Future Extension)
ALTER TABLE schools ADD CONSTRAINT fk_school_type 
FOREIGN KEY (school_type_id) REFERENCES school_types(id);

ALTER TABLE users ADD CONSTRAINT fk_user_school 
FOREIGN KEY (school_id) REFERENCES schools(id);

ALTER TABLE content ADD CONSTRAINT fk_content_school 
FOREIGN KEY (school_id) REFERENCES schools(id);

ALTER TABLE school_teachers ADD CONSTRAINT fk_school_teacher_school 
FOREIGN KEY (school_id) REFERENCES schools(id);

ALTER TABLE school_teachers ADD CONSTRAINT fk_school_teacher_user 
FOREIGN KEY (user_id) REFERENCES users(id);

ALTER TABLE school_students ADD CONSTRAINT fk_school_student_school 
FOREIGN KEY (school_id) REFERENCES schools(id);

ALTER TABLE school_students ADD CONSTRAINT fk_school_student_user 
FOREIGN KEY (user_id) REFERENCES users(id);

ALTER TABLE school_classes ADD CONSTRAINT fk_school_class_school 
FOREIGN KEY (school_id) REFERENCES schools(id);

ALTER TABLE school_class_enrollments ADD CONSTRAINT fk_enrollment_class 
FOREIGN KEY (class_id) REFERENCES school_classes(id);

ALTER TABLE school_class_enrollments ADD CONSTRAINT fk_enrollment_student 
FOREIGN KEY (student_id) REFERENCES school_students(id);

-- Platform Admin foreign key constraints (Future Extension)
ALTER TABLE content_access ADD CONSTRAINT fk_content_access_assigned_by 
FOREIGN KEY (assigned_by) REFERENCES users(id);

ALTER TABLE admin_content_assignments ADD CONSTRAINT fk_admin_content_admin 
FOREIGN KEY (admin_id) REFERENCES users(id);

ALTER TABLE admin_content_assignments ADD CONSTRAINT fk_admin_content_user 
FOREIGN KEY (user_id) REFERENCES users(id);

ALTER TABLE admin_content_assignments ADD CONSTRAINT fk_admin_content_content 
FOREIGN KEY (content_id) REFERENCES content(id);

ALTER TABLE admin_subject_assignments ADD CONSTRAINT fk_admin_subject_admin 
FOREIGN KEY (admin_id) REFERENCES users(id);

ALTER TABLE admin_subject_assignments ADD CONSTRAINT fk_admin_subject_user 
FOREIGN KEY (user_id) REFERENCES users(id);

ALTER TABLE admin_subject_assignments ADD CONSTRAINT fk_admin_subject_subject 
FOREIGN KEY (subject_id) REFERENCES subjects(id);

ALTER TABLE admin_user_registrations ADD CONSTRAINT fk_admin_registration_admin 
FOREIGN KEY (admin_id) REFERENCES users(id);

ALTER TABLE admin_user_registrations ADD CONSTRAINT fk_admin_registration_user 
FOREIGN KEY (user_id) REFERENCES users(id);

ALTER TABLE admin_relation_management ADD CONSTRAINT fk_admin_relation_admin 
FOREIGN KEY (admin_id) REFERENCES users(id);

ALTER TABLE admin_relation_management ADD CONSTRAINT fk_admin_relation_user 
FOREIGN KEY (user_id) REFERENCES users(id);

-- University foreign key constraints (Future Extension)
ALTER TABLE faculties ADD CONSTRAINT fk_faculty_university 
FOREIGN KEY (university_id) REFERENCES universities(id);

ALTER TABLE university_stages ADD CONSTRAINT fk_stage_faculty 
FOREIGN KEY (faculty_id) REFERENCES faculties(id);

ALTER TABLE departments ADD CONSTRAINT fk_department_faculty 
FOREIGN KEY (faculty_id) REFERENCES faculties(id);

ALTER TABLE university_subjects ADD CONSTRAINT fk_subject_faculty 
FOREIGN KEY (faculty_id) REFERENCES faculties(id);

ALTER TABLE university_subjects ADD CONSTRAINT fk_subject_department 
FOREIGN KEY (department_id) REFERENCES departments(id);

ALTER TABLE university_subjects ADD CONSTRAINT fk_subject_stage 
FOREIGN KEY (university_stage_id) REFERENCES university_stages(id);
```

### 2. Business Logic Constraints

```sql
-- Teachers can only create content for subjects and stages they teach
CREATE TRIGGER check_teacher_subject_stage 
BEFORE INSERT ON content 
FOR EACH ROW 
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM user_subjects us 
        JOIN user_educational_stages ues ON us.user_id = ues.user_id 
        WHERE us.user_id = NEW.teacher_id 
        AND us.subject_id = NEW.subject_id 
        AND us.is_teaching = true
        AND ues.educational_stage_id = NEW.educational_stage_id 
        AND ues.is_teaching = true
    ) THEN
        SIGNAL SQLSTATE '45000' 
        SET MESSAGE_TEXT = 'Teacher cannot create content for untaught subject or stage';
    END IF;
END;

-- Teachers can only create content for semesters they teach
CREATE TRIGGER check_teacher_semester 
BEFORE INSERT ON content 
FOR EACH ROW 
BEGIN
    IF NEW.semester_id IS NOT NULL AND NOT EXISTS (
        SELECT 1 FROM user_semesters us 
        WHERE us.user_id = NEW.teacher_id 
        AND us.semester_id = NEW.semester_id 
        AND us.is_teaching = true
    ) THEN
        SIGNAL SQLSTATE '45000' 
        SET MESSAGE_TEXT = 'Teacher cannot create content for untaught semester';
    END IF;
END;

-- Teachers can only create content for educational paths they teach
CREATE TRIGGER check_teacher_path 
BEFORE INSERT ON content 
FOR EACH ROW 
BEGIN
    IF NEW.path_id IS NOT NULL AND NOT EXISTS (
        SELECT 1 FROM user_educational_paths uep 
        WHERE uep.user_id = NEW.teacher_id 
        AND uep.path_id = NEW.path_id 
        AND uep.is_teaching = true
    ) THEN
        SIGNAL SQLSTATE '45000' 
        SET MESSAGE_TEXT = 'Teacher cannot create content for untaught educational path';
    END IF;
END;
```

## Performance Optimization

### 1. Indexing Strategy

```sql
-- Indexes for common queries
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_users_educational_stage ON users(educational_stage_id);
CREATE INDEX idx_content_subject_stage ON content(subject_id, educational_stage_id);
CREATE INDEX idx_content_semester ON content(semester_id);
CREATE INDEX idx_content_path ON content(path_id);
CREATE INDEX idx_content_teacher ON content(teacher_id);
CREATE INDEX idx_content_school ON content(school_id);
CREATE INDEX idx_content_access_user ON content_access(user_id);
CREATE INDEX idx_purchases_user ON purchases(user_id);
CREATE INDEX idx_user_subjects_teaching ON user_subjects(user_id, is_teaching);
CREATE INDEX idx_user_educational_stages_teaching ON user_educational_stages(user_id, is_teaching);
CREATE INDEX idx_user_semesters_teaching ON user_semesters(user_id, is_teaching);
CREATE INDEX idx_user_educational_paths_teaching ON user_educational_paths(user_id, is_teaching);
CREATE INDEX idx_school_teachers_school ON school_teachers(school_id);
CREATE INDEX idx_school_students_school ON school_students(school_id);
CREATE INDEX idx_school_classes_school ON school_classes(school_id);
CREATE INDEX idx_admin_content_assignments_admin ON admin_content_assignments(admin_id);
CREATE INDEX idx_admin_subject_assignments_admin ON admin_subject_assignments(admin_id);
CREATE INDEX idx_admin_user_registrations_admin ON admin_user_registrations(admin_id);
CREATE INDEX idx_admin_relation_management_admin ON admin_relation_management(admin_id);
```

### 2. Query Optimization

```sql
-- Optimized query for student dashboard (semester-based)
SELECT c.title_ar, c.title_en, s.name_ar, s.name_en, 
       es.name_ar, es.name_en, sem.name_ar, sem.name_en, ca.access_type
FROM content c 
JOIN subjects s ON c.subject_id = s.id 
JOIN educational_stages es ON c.educational_stage_id = es.id 
JOIN semesters sem ON c.semester_id = sem.id 
JOIN content_access ca ON c.id = ca.content_id 
WHERE ca.user_id = ? 
AND c.status = 'published'
ORDER BY c.created_at DESC;

-- Optimized query for student dashboard (path-based)
SELECT c.title_ar, c.title_en, s.name_ar, s.name_en, 
       es.name_ar, es.name_en, ep.name_ar, ep.name_en, ca.access_type
FROM content c 
JOIN subjects s ON c.subject_id = s.id 
JOIN educational_stages es ON c.educational_stage_id = es.id 
JOIN educational_paths ep ON c.path_id = ep.id 
JOIN content_access ca ON c.id = ca.content_id 
WHERE ca.user_id = ? 
AND c.status = 'published'
ORDER BY c.created_at DESC;
```

## Conclusion

This relational structure ensures:

1. **Proper Access Control**: Users can only access appropriate content
2. **Educational Alignment**: Content is properly categorized by stage and subject
3. **Scalability**: System can handle multiple educational stages and subjects
4. **Flexibility**: Teachers can create content for specific subjects and stages
5. **Data Integrity**: Proper relationships prevent orphaned or invalid data
6. **Performance**: Optimized queries for fast content retrieval
7. **Multilingual Support**: All content supports Arabic and English
8. **User Experience**: Intuitive navigation based on educational structure
9. **Future Extensibility**: University structure ready for higher education expansion

The relationships create a comprehensive educational ecosystem that supports the Egyptian curriculum while maintaining flexibility for future expansion and customization.

## Future University Extension Benefits

### 1. **Hierarchical Flexibility**
- **K-12**: Educational Stages → Semesters/Paths → Subjects → Content
- **University**: Universities → Faculties → Departments → University Stages → University Subjects → Content

### 2. **Role-Based Access Control**
- **K-12**: Students access content by educational stage, semester/path, and subject
- **University**: Students access content by faculty, department, and year level

### 3. **Content Organization**
- **K-12**: Content organized by grade level, semester/path, and subject
- **University**: Content organized by faculty, department, and academic year

### 4. **Teacher Management**
- **K-12**: Teachers assigned to subjects, educational stages, and semesters/paths
- **University**: Professors assigned to faculties, departments, and university subjects

### 5. **Scalability Features**
- Support for multiple universities
- Faculty-specific content management
- Department-based specialization
- Year-level progression tracking
- Credit hour management
- Semester-based organization
- **K-12 Semester Management**: Primary, Prep, 1st Secondary semesters
- **K-12 Path Management**: 2nd & 3rd Secondary scientific/literature paths
- **Flexible Subject Assignment**: Subjects can be semester-specific or path-specific
- **School Management**: Multi-tenant school accounts with subscription plans
- **School Type Classification**: International, National, and Official Language Schools
- **Teaching Language Support**: Content and user management by teaching language
- **School Class Management**: Virtual classrooms with teacher-student assignments
- **School Content Isolation**: School-specific content and user management
- **Platform Admin Management**: Comprehensive user and content management capabilities
- **Admin Content Assignment**: Manual lesson and subject assignment to students
- **Admin User Registration**: Direct user registration for teachers, students, and schools
- **Admin Relation Management**: Management of user relationships and assignments

This extensible design allows the platform to grow from K-12 education to comprehensive higher education support while maintaining the same core architecture and user experience principles. 