exports.meta = {
  university: 'National University, Bangladesh',
  college: 'Dhaka City College',
  dept: 'Department of Computer Science and Engineering',
  title: 'SaaS-Based Human Resource Management System',
  subtitle: 'BluHRM: A Multi-Tenant Platform for Attendance, Performance Management and Online Recruitment',
  short: 'BluHRM: A Multi-Tenant SaaS Human Resource Management System',
  author: 'Md Abdullah',
  reg: '20502002717',
  session: '2021–2022',
  supervisor: 'Md Shahiduzzaman',
  supervisorTitle: 'Assistant Professor, Department of CSE, Dhaka City College',
  degree: 'Bachelor of Science in Computer Science and Engineering',
  date: 'December 2026',
};

exports.front = [
  {
    title: 'Declaration',
    blocks: [
      ['p', 'I hereby declare that this project thesis, entitled “SaaS-Based Human Resource Management System — BluHRM: A Multi-Tenant Platform for Attendance, Performance Management and Online Recruitment”, is the result of my own work carried out under the supervision of Md Shahiduzzaman, Assistant Professor, Department of Computer Science and Engineering, Dhaka City College.'],
      ['p', 'The software described in this thesis was designed, implemented and tested by me. Every screenshot, database figure and test result reported here was produced from the working system. Sources of external ideas, frameworks and libraries are acknowledged in the References. Neither this thesis nor any part of it has been submitted elsewhere for the award of any degree or diploma.'],
    ],
    signatures: [['Md Abdullah', 'Registration No.: 20502002717', 'Session: 2021–2022']],
  },
  {
    title: 'Certificate of Approval',
    blocks: [
      ['p', 'This is to certify that the project thesis entitled “SaaS-Based Human Resource Management System — BluHRM: A Multi-Tenant Platform for Attendance, Performance Management and Online Recruitment”, submitted by Md Abdullah, Registration No. 20502002717, Session 2021–2022, has been accepted as satisfactory in partial fulfilment of the requirements for the degree of Bachelor of Science in Computer Science and Engineering under National University, Bangladesh.'],
    ],
    signatures: [
      ['Md Shahiduzzaman', 'Supervisor', 'Assistant Professor, Department of CSE, Dhaka City College'],
      ['Md Jahangir Alam', 'Head of the Department', 'Associate Professor, Department of CSE, Dhaka City College'],
      ['External Examiner', 'Name and designation: ________________________'],
    ],
  },
  {
    title: 'Acknowledgement',
    blocks: [
      ['p', 'All praise is due to Almighty Allah, who gave me the strength and patience to complete this work.'],
      ['p', 'I am deeply grateful to my supervisor, Md Shahiduzzaman, Assistant Professor, Department of Computer Science and Engineering, Dhaka City College, for his guidance, timely feedback and encouragement throughout the project. His advice on scoping the system and on presenting the results shaped this thesis.'],
      ['p', 'I thank Md Jahangir Alam, Head of the Department, and all the teachers of the department for the knowledge and support they provided during my undergraduate studies. I am also thankful to the HR and operations staff of the small companies I spoke with, whose day-to-day problems with attendance sheets, leave requests and recruitment spreadsheets inspired the requirements of this system.'],
      ['p', 'Finally, I thank my parents and family for their constant support, and my friends for testing the system and reporting issues.'],
    ],
  },
  {
    title: 'Abstract',
    blocks: [
      ['p', 'Small and medium-sized companies in Bangladesh still manage much of their workforce with paper registers, spreadsheets and messaging groups. Attendance is collected on standalone fingerprint terminals, leave is requested verbally, task progress is scattered across chats, and hiring is handled through email attachments. Commercial HR platforms exist, but they are priced per employee in foreign currency, are not adapted to local practice such as the Friday weekly holiday, and rarely connect to the low-cost biometric terminals that these companies already own.'],
      ['p', 'This thesis presents **BluHRM**, a multi-tenant Software-as-a-Service (SaaS) Human Resource Management System that lets one installation serve many companies while keeping each company’s data isolated. The system is built with Laravel 12 (PHP), Vue 3 with Inertia.js, Tailwind CSS and MySQL/MariaDB. It provides four role-based workspaces — Super Admin, Company Admin, Employee and Candidate — and covers company onboarding, employee records with private document storage, departments, positions and shifts, live biometric attendance, leave management, task assignment with daily work updates, role-specific Key Performance Indicator (KPI) reports, an automatic monthly performance score, payslip generation and a public, rate-limited recruitment funnel with IQ and departmental assessments.'],
      ['p', 'Multi-tenancy is implemented with a shared database and row-level isolation: every tenant-owned table carries a `company_id` foreign key and every query is scoped through a single tenant-resolution rule. Biometric terminals push punches through a WebSocket bridge to an authenticated endpoint that converts them into check-in and check-out records using shift times and a grace period. The performance score combines task completion and timeliness (40%), attendance (25%), daily updates (15%) and review ratings (20%), re-normalising when a factor has no data.'],
      ['p', 'The database contains 35 tables, of which 22 hold domain data. The system was verified with 58 automated feature and unit tests (357 assertions, all passing), including dedicated tests for cross-tenant access, document privacy, rate limits and security headers, and with a manual walk-through of every screen on a seeded data set of three companies, 40 users and 1,188 attendance records. The results show that a single, low-cost deployment can give small companies an integrated and secure HR workflow.'],
      ['p', '**Keywords:** Human Resource Management, Software as a Service, multi-tenancy, biometric attendance, performance management, KPI, recruitment, Laravel, Vue.js.'],
    ],
  },
];

exports.abbreviations = [
  ['API', 'Application Programming Interface'], ['CRUD', 'Create, Read, Update, Delete'], ['CSRF', 'Cross-Site Request Forgery'],
  ['CSS', 'Cascading Style Sheets'], ['DB', 'Database'], ['ERD', 'Entity–Relationship Diagram'], ['FK', 'Foreign Key'],
  ['HRM', 'Human Resource Management'], ['HRMS', 'Human Resource Management System'], ['HTTP(S)', 'Hypertext Transfer Protocol (Secure)'],
  ['IQ', 'Intelligence Quotient (aptitude test)'], ['JSON', 'JavaScript Object Notation'], ['KPI', 'Key Performance Indicator'],
  ['MVC', 'Model–View–Controller'], ['NDA', 'Non-Disclosure Agreement'], ['NID', 'National Identity Document'],
  ['ORM', 'Object–Relational Mapping'], ['OWASP', 'Open Worldwide Application Security Project'], ['PK', 'Primary Key'],
  ['RBAC', 'Role-Based Access Control'], ['SaaS', 'Software as a Service'], ['SME', 'Small and Medium-sized Enterprise'],
  ['SPA', 'Single-Page Application'], ['SQL', 'Structured Query Language'], ['UI / UX', 'User Interface / User Experience'],
  ['WS', 'WebSocket'], ['XSS', 'Cross-Site Scripting'],
];
