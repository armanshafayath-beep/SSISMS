AI Usage Log

1. AI Tools Used

- ChatGPT (OpenAI)
- Gemini (Google)

2. Purpose of AI Usage

ChatGPT and Gemini were used as assistance tools during the development of SSISMS. They helped with PHP OOP, MySQL database operations, HTML, CSS, Bootstrap, JavaScript Fetch/Ajax, debugging and improving the implementation of project requirements. AI-generated suggestions were reviewed, modified where necessary and tested during development.

3. AI-Assisted Features

### 3.1 Login, Signup and Authentication

- Prompt: Asked for assistance implementing login and signup functionality using PHP, MySQL, sessions and secure password handling.
- AI Output: Provided code suggestions for authentication, form validation, session handling and password verification.
- Changes Made: The suggested implementation was adapted to the project structure. Passwords were handled using `password_hash()` and `password_verify()`, and the authentication functionality was tested.

3.2 Product Management

- Prompt: Asked for help implementing product CRUD operations using PHP OOP and MySQL.
- AI Output: Provided code suggestions for adding, displaying, editing, deleting and searching products.
- Changes Made: The code was adapted to the database structure and project design. Product management operations were tested through the admin panel.

3.3 Category Management

- Prompt: Asked for assistance implementing category management functionality.
- AI Output:Provided code suggestions for adding, editing, deleting and displaying product categories.
- Changes Made: The suggested code was integrated into the project and tested with different categories.

3.4 Inventory Management

- Prompt: Asked for help implementing inventory management and stock status tracking.
- AI Output: Provided code suggestions for displaying stock quantities, identifying low-stock and out-of-stock products, and managing inventory information.
- Changes Made: Inventory functionality was integrated into the admin panel and tested with different stock conditions.

3.5 POS and Sales Management

- Prompt: Asked for assistance implementing a Point of Sale system with sales processing and automatic inventory updates.
- AI Output: Provided code suggestions for product selection, sales processing, quantity handling and stock updates.
- Changes Made: The implementation was adapted to the project database and tested through sales transactions and inventory updates.

3.6 Customer Management

- Prompt: Asked for help implementing customer management using PHP OOP and MySQL.
- AI Output: Provided code suggestions for adding, displaying, editing, deleting and searching customer records.
- Changes Made: The code was integrated into the project and tested through the customer management page.

3.7 Credit Ledger

- Prompt: Asked for assistance implementing customer credit management and credit payment tracking.
- AI Output: Provided code suggestions for displaying outstanding balances and managing customer credit-related records.
- Changes Made: The functionality was integrated into the project and tested through the Credit Ledger page.

3.8 Reports and CSV Export

- Prompt: Asked for assistance generating sales reports, revenue summaries, estimated profit reports and CSV exports.
- AI Output: Provided code suggestions for report generation, SQL queries, report summaries and CSV export functionality.
- Changes Made: The report functionality was adapted and tested. A PHP `fputcsv()` deprecation warning was corrected by explicitly providing the escape parameter.

3.9 Profile Management

- Prompt: Asked for assistance adding profile editing and password-changing functionality.
- AI Output: Provided code suggestions for updating profile information and changing account passwords.
- Changes Made: The initial Profile Page was developed independently. Later, AI-assisted profile editing and password-changing functionality was added and tested.

3.10 Fetch/Ajax Functionality

- Prompt: Asked for assistance implementing JavaScript Fetch/Ajax functionality to communicate with PHP backend operations.
- AI Output: Provided code suggestions for asynchronous requests, data handling, loading states and updating the interface.
- Changes Made: Fetch/Ajax functionality was integrated into the project and tested.

3.11 Error Handling and Custom 404 Page

- Prompt: Asked for assistance improving error handling and creating a custom 404 error page.
- AI Output: Provided code suggestions for friendly error handling and custom 404 page design.
- Changes Made: The custom 404 page was integrated into the project and tested by accessing a non-existing URL.

4. Independent Student Contribution (Without AI)

I independently created the initial Profile Page (`profile.php`) without using AI. I developed its initial structure and displayed the logged-in user's account information.

Later, AI assistance was used to implement profile editing and password-changing functionality.

5. Testing and Verification

The implemented features were tested locally using XAMPP, PHP and MySQL. Testing included login, signup, profile updates, password changes, product and category management, inventory operations, sales transactions, customer management, credit ledger, reports, role-based permissions, search functionality and the custom 404 page.

6. Student Responsibility

AI-generated suggestions were reviewed, adapted and tested during implementation. I am responsible for understanding the code, its functionality and the implementation decisions made in the project.