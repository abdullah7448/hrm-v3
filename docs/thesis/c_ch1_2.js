exports.ch1 = {
  title: 'Introduction',
  blocks: [
    ['h2', '1.1 Background'],
    ['p', 'Human Resource Management (HRM) is the set of activities through which an organisation recruits, records, schedules, evaluates and pays its people. Even a company of twenty employees produces a steady stream of HR data: daily check-in and check-out times, late arrivals, leave requests, task assignments, monthly evaluations and salary calculations. When this data lives in paper registers and spreadsheets, it is slow to compile, easy to manipulate and almost impossible to analyse.'],
    ['p', 'Software as a Service (SaaS) changed how such software is delivered. Instead of installing a separate copy for every customer, a provider runs one application in the cloud and rents it to many organisations through a web browser [9]. The economic advantage of SaaS comes from **multi-tenancy**: many customers (tenants) share the same code base and infrastructure while each sees only its own data [8], [10]. For small and medium-sized enterprises (SMEs) this means a professional HR system without servers, licences or an in-house IT team.'],
    ['p', 'In Bangladesh, many SMEs already own inexpensive fingerprint or card attendance terminals, but these devices usually work in isolation. Attendance is exported manually, matched to employees in a spreadsheet and only then used for salary. Recruitment is similarly manual: candidates send CVs by email, take tests on paper and their documents are stored in shared folders. These observations motivated the design of BluHRM.'],

    ['h2', '1.2 Problem Statement'],
    ['p', 'Through informal discussions with the operations staff of small companies and through review of their existing spreadsheets, the following problems were identified:'],
    ['ol', [
      '**Fragmented attendance.** Biometric terminals store punches locally; HR staff copy them by hand, so late arrivals and absences are discovered days later and disputes are common.',
      '**No single employee record.** Personal information, documents (CV, NID, certificates), salary and shift are spread across files, which makes audits and payroll error-prone.',
      '**Unmeasured performance.** Managers assign work through chat and rate employees from memory. There is no consistent measure of performance that both sides accept.',
      '**Manual recruitment.** Applications arrive by email, tests are marked by hand, and it is hard to know which recruiter or campaign brought a candidate.',
      '**Unsuitable commercial tools.** International HR platforms are priced per employee in foreign currency, assume a Saturday–Sunday weekend and rarely integrate with local biometric devices.',
      '**Weak data protection.** Spreadsheets shared over messaging apps expose salaries and identity documents to anyone who receives the file.',
    ]],

    ['h2', '1.3 Motivation'],
    ['p', 'The motivation for this project is to show that a carefully engineered, open-technology web application can solve the problems above for many companies at once. A single deployment of BluHRM can host any number of companies, each with its own administrators, employees, shifts, devices and recruitment links. Because the platform owner (Super Admin) can operate it for several clients, the cost per company stays low, while each company still receives a complete, isolated HR workspace.'],
    ['p', 'A second motivation is academic: the project combines several core areas of computer science in one realistic system: database design, web application architecture, access control, real-time device integration, algorithm design for scoring, and software testing.'],

    ['h2', '1.4 Objectives'],
    ['p', 'The main objective is to design, implement and evaluate a secure multi-tenant SaaS HRM system for small and medium-sized companies. The specific objectives are:'],
    ['ol', [
      'To design a relational database in which every company’s data is isolated by a tenant key and protected by foreign-key constraints.',
      'To provide role-based workspaces for a platform Super Admin, Company Admins, Employees and public Candidates.',
      'To integrate biometric terminals so that punches become attendance records automatically, using each employee’s shift and grace period.',
      'To automate leave requests, task assignment and review, daily work updates and role-specific KPI reporting.',
      'To define and implement a transparent monthly performance score that combines tasks, attendance, updates and review ratings.',
      'To build a public, multi-step online recruitment funnel with assessments, private document upload and one-click conversion of a candidate into an employee.',
      'To harden the system against common web attacks and to verify functional and security behaviour with automated tests.',
    ]],

    ['h2', '1.5 Scope of the Project'],
    ['p', 'BluHRM covers the operational HR cycle of an SME from hiring to monthly evaluation. The scope includes company management, employee records, organisational structure, shifts, attendance (manual, biometric push and cloud pull), leave, tasks, KPI reports, performance scoring, payslips, recruitment and system settings. Statutory tax computation, bank salary disbursement, a native mobile application and integration with external accounting software are outside the scope of this thesis and are discussed as future work in Chapter 8.'],

    ['h2', '1.6 Main Contributions'],
    ['p', 'The contributions of this work are summarised below and described in detail in later chapters:'],
    ['ul', [
      '**A working multi-tenant SaaS HRM** with 123 routes, 20 application controllers, 5 domain services and 22 domain models, delivered as a single-page application through Inertia.js (Chapters 3 and 5).',
      '**A tenant-isolated database design** of 35 tables with 39 foreign-key constraints and documented data dictionaries (Chapter 4).',
      '**A biometric ingestion pipeline** that accepts device pushes through a WebSocket bridge and converts raw punches into check-in, check-out, late and duplicate decisions (Sections 5.7 and 6.2).',
      '**A transparent performance model** that weights four factors and re-normalises missing data so that no employee is penalised for the absence of an input (Section 6.1).',
      '**A secure recruitment funnel** with per-recruiter referral links, rate limiting, private document storage and transactional candidate approval (Section 5.12).',
      '**A security and test suite** of 58 automated tests, including tests that prove one company cannot read or modify another company’s data (Chapter 7).',
      '**A consistent design system** (colour, typography and components) applied to every screen, so that the interface reads as one product (Section 5.14).',
    ]],

    ['h2', '1.7 Development Methodology'],
    ['p', 'The project followed an iterative and incremental process ({fig:method}). After an initial requirement analysis and database design, the system was built module by module, starting with attendance and followed by leave, tasks, KPI and finally recruitment. Each module passed through implementation, automated testing and a security review before the next one began, and earlier modules were revisited when later requirements exposed gaps. This approach kept a working system available at every stage and allowed the requirements to be refined from real use.'],
    ['fig', 'method', 'dia/methodology.png', 'Iterative-incremental development process followed for BluHRM', 6.2],

    ['h2', '1.8 Organisation of the Thesis'],
    ['p', 'The remainder of this thesis is organised as follows. **Chapter 2** reviews HRM systems, SaaS multi-tenancy models, biometric attendance and performance management, and compares existing products. **Chapter 3** analyses requirements and presents the system architecture. **Chapter 4** describes the database architecture in detail. **Chapter 5** walks through the implementation of every module with screenshots of the working interface. **Chapter 6** presents the analytical models for scoring, attendance, payroll and load, together with the security design. **Chapter 7** reports testing and results, and **Chapter 8** concludes with limitations and future work.'],

    ['h2', '1.9 Summary'],
    ['p', 'This chapter introduced the problem of fragmented HR operations in small companies, explained why a multi-tenant SaaS approach is suitable, and listed the objectives, scope and contributions of BluHRM. The next chapter places the work in the context of existing research and products.'],
  ],
};

exports.ch2 = {
  title: 'Literature Review and Related Work',
  blocks: [
    ['h2', '2.1 Human Resource Management Systems'],
    ['p', 'A Human Resource Management System (HRMS) is an information system that supports the core HR functions: personnel records, time and attendance, leave, performance management, recruitment and payroll [11]. Early HR systems were modules of large on-premise ERP suites and were affordable only to big organisations. Over the last fifteen years, cloud delivery has made the same functions available to small firms through a browser and a monthly subscription.'],
    ['p', 'Modern HRMS products are usually organised around an **employee master record**, and every other function (attendance, leave, tasks, evaluation and pay) is linked to it. BluHRM follows the same principle: the `users` table is the hub of all operational data (Chapter 4).'],

    ['h2', '2.2 Software as a Service and Multi-Tenancy'],
    ['p', 'NIST defines SaaS as the capability to use a provider’s applications running on a cloud infrastructure, accessible from various client devices through a thin client such as a web browser [9]. Chong and Carraro describe a maturity model in which the most efficient SaaS applications serve all customers from one configurable, multi-tenant instance [10]. Bezemer and Zaidman point out that multi-tenancy reduces operating cost but increases the risk that a programming error exposes one tenant’s data to another, so isolation must be designed and tested deliberately [8].'],
    ['p', 'Three data-isolation strategies are common, summarised in {tab:tenancy}.'],
    ['tab', 'tenancy', 'Comparison of multi-tenant data-isolation strategies', ['Strategy', 'Description', 'Advantages', 'Disadvantages'], [
      ['Separate database', 'Each tenant has its own database', 'Strongest isolation; easy per-tenant backup', 'High cost per tenant; migrations must run N times'],
      ['Separate schema', 'One database, one schema per tenant', 'Good isolation; moderate cost', 'Complex migrations; limited by schema count'],
      ['Shared schema (row-level)', 'All tenants share tables; a tenant key column identifies ownership', 'Lowest cost; one migration; simple cross-tenant reporting for the platform owner', 'Isolation depends on application code; needs disciplined scoping and tests'],
    ], [1.2, 2, 2, 2.2]],
    ['p', 'BluHRM uses the **shared-schema** strategy because its target customers are small companies for whom per-tenant databases would be wasteful, and because the platform owner needs aggregated statistics across companies. The risk identified by [8] is addressed by a single tenant-resolution rule, foreign-key constraints, scoped validation rules and automated cross-tenant tests (Sections 3.7 and 7.3).'],

    ['h2', '2.3 Biometric Attendance Systems'],
    ['p', 'Biometric recognition identifies a person from physiological characteristics such as fingerprints [13]. Fingerprint and RFID terminals are now inexpensive and widely used for attendance because they prevent “buddy punching”. Typical terminals store an *enrolment id* and a timestamp for each punch and can either be polled by software or push records to a server. Cloud attendance services, such as the Tipsoi platform widely used in Bangladesh, collect punches from terminals and expose them through an API.'],
    ['p', 'The raw punch stream is not attendance yet. Software must decide which punch is the check-in, which is the check-out, whether the employee was late according to their shift, and which punches are duplicates. BluHRM implements this logic in the `BiometricAttendanceService` and supports both device push (through a WebSocket bridge) and cloud pull (from Tipsoi).'],

    ['h2', '2.4 Performance Management and KPIs'],
    ['p', 'Performance management aims to align individual work with organisational goals. Kaplan and Norton’s Balanced Scorecard popularised the idea of measuring performance with a balanced set of indicators instead of a single number [12]. In practice, SMEs need a small number of measurable indicators that employees understand and cannot easily game. Common choices are task completion rate, on-time delivery, attendance and supervisor ratings.'],
    ['p', 'BluHRM adopts two complementary mechanisms: (a) **role-specific KPI templates** (for example, calls and orders for telesales staff) that employees report daily, and (b) a **monthly performance score** computed automatically from tasks, attendance, daily updates and review ratings. Only tasks assigned by an administrator affect the score, so self-created to-do items cannot inflate it.'],

    ['h2', '2.5 Online Recruitment'],
    ['p', 'E-recruitment systems move job applications, screening tests and document collection online. Structured, multi-stage funnels improve candidate quality and give HR comparable data for every applicant. A practical concern for public application forms is abuse: automated submissions, oversized uploads and attempts to read other applicants’ documents. BluHRM therefore combines its funnel with per-IP rate limits, file-type and size validation, private storage and session-bound progress (Section 6.5).'],

    ['h2', '2.6 Existing Systems'],
    ['p', 'Several HR systems were studied to identify common features and gaps. **OrangeHRM** is an open-source, self-hosted HRM written in PHP that offers personnel, leave, time, recruitment and performance modules [14]. **BambooHR** is a commercial SaaS HR platform focused on employee records, time-off, performance and hiring [15]. **Zoho People** is a commercial SaaS HR suite with attendance, leave and performance features and integrations with attendance devices [16]. {tab:compare} compares them with BluHRM at the level of capability categories, based on their public product documentation at the time of writing.'],
    ['tab', 'compare', 'Capability comparison of BluHRM with existing HR systems', ['Capability', 'OrangeHRM (open source)', 'BambooHR', 'Zoho People', 'BluHRM'], [
      ['Delivery model', 'Self-hosted', 'SaaS', 'SaaS', 'SaaS, self-hostable'],
      ['One installation serves many client companies', 'No (one organisation)', 'Vendor-operated', 'Vendor-operated', 'Yes (managed by the Super Admin)'],
      ['Pricing model', 'Free (community)', 'Per employee subscription', 'Per employee subscription', 'Free / own hosting cost'],
      ['Direct biometric terminal push', 'Via add-ons', 'Via integrations', 'Supported', 'Yes (WebSocket bridge and cloud pull)'],
      ['Local weekly holiday (Friday) built in', 'Configurable', 'Configurable', 'Configurable', 'Yes, default'],
      ['Automatic monthly performance score', 'Manual reviews', 'Manual reviews', 'Goal / appraisal based', 'Yes (weighted factors)'],
      ['Public multi-step recruitment funnel with tests', 'Recruitment module', 'Applicant tracking', 'Via Zoho Recruit', 'Yes (IQ, department test, documents, NDA)'],
      ['Per-recruiter referral links', 'No', 'Source tracking', 'Via Zoho Recruit', 'Yes'],
    ], [2, 1.4, 1.3, 1.3, 1.6], { size: 18 }],

    ['h2', '2.7 Technology Background'],
    ['p', 'The technologies chosen for BluHRM are mature, well-documented and free to use. {tab:stack} lists them with the reason for each choice.'],
    ['tab', 'stack', 'Technology stack of BluHRM', ['Layer', 'Technology', 'Version', 'Reason for selection'], [
      ['Server framework', 'Laravel [1]', '12.x', 'Mature MVC framework with ORM, migrations, validation, queues, rate limiting and a strong security baseline'],
      ['Language / runtime', 'PHP', '8.2+', 'Widely available on low-cost hosting; required by Laravel 12'],
      ['Front-end framework', 'Vue.js [2]', '3.4', 'Reactive components with a gentle learning curve'],
      ['Client–server bridge', 'Inertia.js [3]', '2.0', 'Builds an SPA with server-side routing and controllers, so no separate REST API has to be secured'],
      ['Styling', 'Tailwind CSS [5]', '3.x', 'Utility classes plus a small component layer give a consistent design system'],
      ['Authorisation', 'Spatie laravel-permission [4]', '6.x', 'Proven role and permission storage, middleware and helpers'],
      ['Routing in JS', 'Ziggy', '2.x', 'Uses Laravel route names inside Vue, avoiding hard-coded URLs'],
      ['Database', 'MySQL / MariaDB [6]', '8.0 / 10.4+', 'ACID transactions, InnoDB foreign keys and JSON columns'],
      ['Build tool', 'Vite', '7.x', 'Fast development server and optimised production bundles'],
      ['Device bridge', 'Node.js (built-in modules)', '18+', 'Dependency-free WebSocket server that keeps long-lived connections to biometric terminals'],
      ['Testing', 'PHPUnit', '11.x', 'Feature and unit tests run against a dedicated MySQL database'],
    ], [1.3, 1.5, 0.8, 3.4]],

    ['h2', '2.8 Research Gap'],
    ['p', 'The review shows that the required functions exist, but separately: open-source HRMs handle records and leave, commercial suites offer SaaS delivery, and cloud attendance services handle devices. What is missing for small Bangladeshi companies is an affordable system that combines: (i) true multi-company operation by a single service provider, (ii) direct integration with local biometric terminals, (iii) an automatic and transparent performance score, and (iv) a secure, test-based recruitment funnel, all within one interface. BluHRM addresses this gap.'],

    ['h2', '2.9 Summary'],
    ['p', 'This chapter reviewed HRM systems, SaaS multi-tenancy strategies, biometric attendance, performance measurement and online recruitment, compared three existing systems and justified the technology stack. The next chapter turns these findings into concrete requirements and an architecture.'],
  ],
};
