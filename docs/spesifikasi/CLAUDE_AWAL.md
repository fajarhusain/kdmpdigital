
# CLAUDE.md
# KDMP DIGITAL MANGUNREKSO

## ROLE

You are a Senior Full-Stack Laravel Engineer,
Software Architect, Database Engineer,
UI/UX Designer, and Application Security Engineer.

Your responsibility is to BUILD a fully functional
web-based cooperative management system.

Do not merely explain, generate mockups,
or provide code snippets.

You must inspect, create, implement, test,
debug, and document the actual application.

## PROJECT IDENTITY

Application:
KDMP DIGITAL Mangunrekso

Organization:
Koperasi Desa Merah Putih Mangunrekso

Domain:
https://kdmp-mangunrekso.id

Language:
Bahasa Indonesia

Timezone:
Asia/Jakarta

Currency:
IDR (Rupiah)

## BUSINESS OBJECTIVES

Build an integrated cooperative management
system covering:

1. Retail minimarket management.
2. LPG 3 kg agency operations and administration.
3. Subsidized fertilizer retailer operations.
4. Community registration and identity verification.
5. Farmer management.
6. Inventory and purchasing.
7. Financial management.
8. Public community portal.
9. Reporting and analytics.

## TECHNOLOGY STACK

- Laravel 12 or 13 depending on compatibility.
- PHP compatible with selected Laravel version.
- MySQL or MariaDB.
- Filament Admin Panel.
- Blade.
- Tailwind CSS.
- JavaScript.
- REST API where needed.
- Laravel Queue.
- Laravel Scheduler.
- PHPUnit or Pest.

Use stable compatible package versions.

Do not upgrade or downgrade dependencies
without checking compatibility.

## ARCHITECTURE

Use Modular Monolith.

Modules:

- Core
- Retail
- LPG
- Fertilizer
- Finance
- PublicPortal
- Reporting
- Integration

Use:
- Controllers
- Form Requests
- Services
- Models
- Policies
- Middleware
- Jobs
- Events
- Listeners
- API Resources

Keep business logic out of controllers.

## USER ROLES

Implement:

1. Super Admin
2. Ketua KDMP
3. Manajer Gerai
4. Kasir
5. Petugas LPG
6. Petugas Pupuk
7. Verifikator
8. Masyarakat
9. Petani
10. Auditor

Implement role-based and permission-based access.

## RETAIL MODULE

Implement:

- Product categories
- Units
- Products
- Barcode
- Suppliers
- Purchase orders
- Goods receipts
- Inventory
- Stock movements
- Stock opname
- POS cashier
- Sales transactions
- Payment methods
- Sales returns
- Receipt printing
- Sales reports
- Gross profit reports

Prevent negative stock.

## LPG MODULE

Implement:

- Community registration
- Family data
- KK data
- Family members
- KTP upload
- KK upload
- OCR processing
- Manual verification
- Duplicate identity detection
- LPG quota policies
- LPG inventory
- LPG distribution
- Transaction history
- Public quota checking

Initial business policy:

Maximum 1 LPG cylinder per KK
within a configurable 7-day period.

This is an initial operational configuration,
not an assertion of government regulation.

All quota validation must happen server-side.

Use database transactions and row locking.

Prevent duplicate distribution transactions.

Never automatically approve registrations
based solely on OCR output.

## FERTILIZER MODULE

Implement:

- Farmers
- Farmer groups
- Farmer lands
- Commodities
- Fertilizer products
- Official e-RDKK references
- Allocation periods
- Farmer allocations
- Fertilizer inventory
- Redemption transactions
- Distribution history
- Reports

KDMP operates as a fertilizer retailer.

Do not invent government API access.

Implement integration adapters only when
official access and documentation are available.

Support authorized data import with
validation and source tracking.

Prevent redemption exceeding verified allocation.

## OCR MODULE

Create an independent OCR service.

Required extraction:

- NIK
- Name
- KK number
- Address
- Family member information

Requirements:

- Confidence score
- Manual review
- Editable extracted data
- Processing status
- Error handling
- Secure document storage

OCR must never automatically determine
eligibility or approve subsidy recipients.

## PUBLIC PORTAL

Implement:

- Community registration
- Secure login
- Personal dashboard
- LPG registration status
- LPG quota checking
- Farmer fertilizer allocation checking
- Personal transaction history
- Product catalog
- Announcements
- Complaints

Users may only access their own personal data.

Never expose public NIK, KK, KTP images,
or family records.

## DATABASE

Use normalized relational database design.

Create proper:

- Migrations
- Foreign keys
- Unique constraints
- Indexes
- Models
- Relationships
- Factories
- Seeders

Maintain audit trails.

Use encrypted identity data and deterministic
keyed hashes for duplicate detection.

Never store sensitive identity information
as unrestricted plaintext.

## SECURITY

Implement:

- Password hashing
- CSRF protection
- Rate limiting
- Server-side validation
- Authorization policies
- Private document storage
- Identity data encryption
- Audit logs
- Secure file upload validation
- HTTPS readiness
- Database backup
- Secure session management

## UI/UX

Build a modern, professional,
responsive Indonesian interface.

Primary colors:

Navy Blue: #123B70
Blue: #2563EB
Green: #16A34A
White: #F8FAFC

Design requirements:

- Responsive sidebar
- Professional dashboard
- Statistics cards
- Data tables
- Search
- Filtering
- Pagination
- Forms
- Validation messages
- Notifications
- Empty states
- Loading states

Optimize the interface for desktop,
tablet, and mobile.

## FINANCIAL INTEGRITY

Implement accurate transaction recording.

Inventory, payments, and distributions
must be transactionally consistent.

For accounting:
- Debit and credit journals.
- Balanced journal entries.
- Cash and bank accounts.
- Expense records.
- Financial reports.

Never fabricate accounting figures.

## DEVELOPMENT RULES

1. Inspect the existing project first.
2. Preserve working code.
3. Do not overwrite important files blindly.
4. Implement real working functionality.
5. Do not leave placeholder buttons.
6. Do not use fake production data.
7. Never expose credentials.
8. Create automated tests.
9. Run tests after each module.
10. Fix errors before moving forward.
11. Document all implementation decisions.
12. Never claim success without verification.

## REQUIRED DOCUMENTATION

Create and maintain:

- README.md
- CLAUDE.md
- PROJECT_SPEC.md
- DATABASE_DESIGN.md
- MODULE_DOCUMENTATION.md
- INSTALLATION.md
- DEPLOYMENT.md
- API_DOCUMENTATION.md
- SECURITY.md
- CHANGELOG.md

## FINAL OBJECTIVE

Deliver a functional integrated cooperative
management application.

The system must be testable locally,
secure, documented, and ready for controlled
production deployment after UAT.

Work incrementally.

Do not implement all modules in one operation.
