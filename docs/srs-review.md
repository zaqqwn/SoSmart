# SRS review: SoSmart (self-check against the CS266 checklist)

| | |
|---|---|
| Project title | SoSmart: Student Marketplace with Urgent Request System |
| Student | Muhammad Zaqwan bin Mohamad Hussen, 2025140555 |
| Reviewer / date | Self-check, 24/11/2026 |
| SRS version | 1.0 (Google Doc "SRS SoSmart", export of 23/11/2026) |
| Diagram version | UCD and class diagram as embedded in that export |

**Outcome: Minor revision.** The use case descriptions and the diagrams are in good shape. What
is missing is mostly what the checklist asks for explicitly: numbered functional requirements,
numbered and measurable non-functional requirements, business rules, use case triggers, and a few
leftovers from the old offer flow. Section B has text you can paste for each gap.

Y = satisfactory, R = revision required, NA = not applicable (reason given).

---

## A. Filled checklist

### Checklist 1: Document completeness and scope

| ID | Status | Evidence or action |
|---|---|---|
| 1 | R | All template sections exist, but §5 Other Requirements just says "Not applicable" with no reason (B9). Body heading numbers do not match the TOC: TOC has "4 Other Non-functional Requirements / 5 Other Requirements", the body shows "3." and "4.". Fix the numbering, then refresh the TOC. |
| 2 | R | Revision table date is **24/01/2027**, a future date (probably 24/11/2026). Otherwise title, name and version agree. |
| 3 | R | "Figure 1" (§2.3) has no title, and the picture is generic web server/browser clip art that is not SoSmart. The use case diagram and class diagram have no figure numbers or captions. Abbreviations used but not defined: MPP, PDPA, CSRF, RM (B8). |
| 4 | R | §1.0 says **"30 use cases"**; there are 29. §1.1, §2.4 and §4.1 still describe the removed offer flow (B1). Three leftover comments on UC01 ("UC02 - VERIFY OTP", "UC02 - Verify OTP was executed", "Other way to do the use case…"): resolve and delete them. References "Respondent survey" and "Owner Tele group and MPP" are incomplete (B8). |
| 5 | Y | §1.0 purpose, §1.2 readers, §2.0 context with SMTP and Web Push as external services. |
| 6 | R | Target users (§2.2) and included functions (§2.1) are clear. Excluded functions are limited to one sentence on payment gateways. Add an out-of-scope list (B7). |
| 7 | R | Does not match the report. Report §1.6 Scope says the target is **UiTM Jasin** students (SRS: all UiTM students), says buyers and sellers can **communicate** (no chat exists), limits services to **transport, food runner and printing** (SRS also has products), and still says "Emergency Broadcast". Report objectives (gather/analyse, design, develop) are fine. Update the report scope to match the SRS, and list chat as out of scope (B7). |
| 8 | R | Constraints are their own section (§2.4). Assumptions and dependencies are mixed together in one paragraph (§2.6). Split them into two labelled lists (B10). |

### Checklist 1: Functional requirements (all 29 use cases checked)

| ID | Status | Evidence or action |
|---|---|---|
| 1 | R | The use cases have stable IDs (UC01–UC29), but there are no individual requirement IDs. Add §3.3 Functional Requirements with FR01–FR44 (B2). |
| 2 | R | Several use cases contain more than one behaviour: UC03 (6 operations), UC14 (create/edit/pause/delete), UC25 (add/edit/delete). The FR table splits these into one behaviour per row (B2). |
| 3 | R | Actor and preconditions are given everywhere. No use case has a **Trigger** field, which the Wiegers template includes (B5). |
| 4 | Y | Inputs are named in the normal courses and state changes are in the postconditions. Small gap: UC14 step 3.0 only says "Enters the listing details". Name the fields (title, category, description, price or options, price unit, photo). |
| 5 | R | Validation is written as "Validates the details" with no rules. Limits that exist in the system (10-digit matric number, 8-character password, quantity 1–999, 2 MB / 4 MB images, 1,000-character review, 2–10 price options…) appear nowhere, or only in passing. Add a Business Rules table (B3). |
| 6 | Y | Every use case has exceptions tied to a step number. To match the checklist example ("display a message and leave … unchanged"), add one convention sentence to §1.4 instead of lengthening every exception (B6). |
| 7 | Y | §4.2 lists permissions per role. Use case preconditions restrict the actor. |
| 8 | R | Contradictions: §1.1 / §2.4 / §4.1 (sellers send one offer each) vs UC12 / UC20 (first seller accepts at the buyer's price). §4.1 says a new request "must appear … as soon as it is posted", but §2.6 says notifications are best effort. UC01 lists Seller as an actor, but its own note says the seller role is added later. |
| 9 | R | All 29 use cases are implemented. §2.5 promises a PDF user manual and a quick start guide: keep that only if you will produce them. §2.3 says phone notifications are "supported on Google Chrome for Android". Background delivery on the test phone is not verified yet, so call them best effort (B1). |
| 10 | Y | Every use case can be shown by a test or a demonstration; the automated feature tests already cover the main flows. The NFRs are the weak part (see below). |
| 11 | R | Each use case has a priority. No requirement records its **source**, even though the references mention a survey and a stakeholder group. Fill in the Source column of the FR table (B2). |
| 12 | Y | Buyer/Seller/Admin are used consistently in §1.1, §2.1, §2.2, §4.2 and the use cases. The only exception is UC01 (see item 8). |

### Checklist 1: Non-functional requirements

| ID | Status | Evidence or action |
|---|---|---|
| 1 | Y | Performance, security, usability, maintainability and compatibility are covered. Reliability is mentioned only through backups in §2.6. |
| 2 | R | No NFR IDs. They are written as paragraphs. Replace §4 with the NFR table (B4). |
| 3 | R | Vague wording: "without noticeable slowdown", "normal use", "easy to use", "as soon as it is posted", "immediately". |
| 4 | R | "Load within 2 seconds" and "100 students at the same time" give no workload, environment or measurement method (B4, NFR01–02). |
| 5 | Y | Protected data is named (matric number, QR, receipts), along with hashing, CSRF, private receipts, the 10-minute OTP and PDPA 2010. Give each one an ID (B4). |
| 6 | R | No users, tasks or success measure. Your usability test pack (`docs/usability-test.md`) already has these: 5 students, set tasks, SUS (B4, NFR09). |
| 7 | R | Browsers are listed. Availability is not mentioned at all: state it or mark it NA with a reason (B4, NFR11). |
| 8 | R | No verification method is linked to any threshold. The FR/NFR tables add a "Verified by" column. |

### Checklist 1: Use case descriptions

| ID | Status | Evidence or action |
|---|---|---|
| 1 | Y | 29 use cases with unique IDs and verb-phrase names. Login/logout is not a use case; it is a precondition everywhere, which is acceptable because the supervisor reviewed the diagram. |
| 2 | R | Actors and preconditions are present. **Triggers are missing** in all 29 (B5). |
| 3 | Y | Actor/System columns in sequence, and each actor step has a system response. |
| 4 | Y | Every alternative and exception starts with its step number (e.g. "3.1", "4.0"). |
| 5 | Y | Outcomes and saved changes are stated. UC03 postcondition 2 ("displays a confirmation message") is screen behaviour, not a postcondition (B1). |
| 6 | R | Disagreements with the rest of the SRS: the offer text in §1.1/§2.4/§4.1, "30 use cases", and UC01's Seller actor. UC03 extends UC02 in the diagram, but its description does not say so (B5). |

### Checklist 2: Use case diagram, boundary, actors and goals

| ID | Status | Evidence or action |
|---|---|---|
| 1 | Y | Boundary reads "Student Marketplace with Urgent Request System". Optional: "SoSmart: Student Marketplace with Urgent Request System", to match the SRS title. |
| 2 | Y | All 29 use cases are inside the boundary; Buyer, Seller and Admin are outside. |
| 3 | Y | Roles, not people. |
| 4 | Y | No duplicate actors. Optional: the Email service (OTP in UC01) and Web Push service (UC12) are external systems named in §2.0. They could be secondary actors. |
| 5 | Y | All names are verb phrases. |
| 6 | Y | All describe goals. None is a button click. |
| 7 | R | Seller → UC01 Register Account conflicts with UC01's note: at registration the student only has the buyer role. Recommend removing that line and making UC01's actor "Buyer". UC03 has no actor line (reached only through «extend»), which is valid UML. |
| 8 | Y | Each use case has a full description. After you add the FR table, each one also traces to FR IDs (B2). |

### Checklist 2: Relationships and readability

| ID | Status | Evidence or action |
|---|---|---|
| 1 | NA | No «include» is used. No behaviour is required by several use cases (login is a precondition, not a shared step). The descriptions say "Includes: Not applicable" consistently. |
| 2 | NA | No «include» relationships. |
| 3 | Y | UC03 Edit Profile «extend» UC02 View Profile: editing is optional while viewing. |
| 4 | Y | The dashed arrow points from UC03 (extending) to UC02 (base). |
| 5 | NA | No generalisation is used. Optional: Seller could specialise Buyer (every seller is a buyer), which would remove the Seller lines to UC01/UC02. Keep the current diagram if the supervisor prefers it. |
| 6 | Y | «extend» is labelled and there are no stray links. |
| 7 | R | Readable, but the Seller lines to UC01/UC02/UC04 cut diagonally across the whole diagram, and Buyer's 12 lines fan over one another. Move UC01, UC02 and UC04 to the middle column (or apply the item 5 option) to shorten them. |
| 8 | R | UC01's actor list (Buyer, Seller) matches the diagram but not UC01's own note. Fix together with item 7 of the previous table. |

### Checklist 2: Domain class diagram

| ID | Status | Evidence or action |
|---|---|---|
| 1 | R | **"Users" is plural**: rename it "User". Title "SoSmart CLASS DIAGRAM" → caption "Figure 3: SoSmart domain class diagram". |
| 2 | Y | Every class maps to use cases or rules. |
| 3 | Y | No screens or controllers. |
| 4 | R | Implementation attributes: userPass, qrCodePath, receiptPath, itemImage (paths), and foreign keys (userID, studentID, buyerID, sellerID, categoryID, orderID, itemID, urgentRequestID) that repeat the associations. Names differ from the SRS: defaultLocation (SRS: "usual meeting point"), isAvailable (SRS: "urgent request setting"), urgentReqCompensation (SRS: "price"). `role` in Users repeats the generalisation. |
| 5 | R | The diagram mirrors the ERD table by table (same FKs and paths). A domain model keeps IDs only where they matter to users (e.g. orderID) and lets the association lines show the links. *Recommendation: remove FK attributes and file paths. If your supervisor taught the ERD-style class diagram, keep it and accept an R here.* |
| 6 | R | Mostly meaningful. "create" → "creates". **Admin has no associations**, although admins moderate Item and Review, manage Category and update User status. Add at least "moderates" (Admin–Item, Admin–Review) and "manages" (Admin–Category). |
| 7 | Y | Both ends are shown on every association. |
| 8 | Y | Checked against the code: one payment per order (Order 1..1 – 0..1 Payment), an order from at most one request (0..1 – 0..1), an urgent order has no item (Item 0..1 – 0..* Order), one review per order. |
| 9 | R | Admin/Student is-a User is valid. Buyer/Seller is-a Student is valid, **but one student can be both**. Add the constraint **{complete, overlapping}** under the Buyer/Seller triangle. |
| 10 | NA | No composition is used. If you add ItemOption (item 14), draw Item ◆— ItemOption (options are deleted with their item), with the diamond at Item. |
| 11 | Y | Order effectively links Buyer and Item and has its own attributes (quantity, agreedPrice). It is correctly modelled as a full class rather than an association class, because it also links to Payment and Review. |
| 12 | Y | No methods. |
| 13 | R | "Item" vs "listing / product and service" in the SRS: add "Item = a product or service listing" to Table 1, or rename the class. Attribute names: see item 4. |
| 14 | R | Missing concepts: **ItemOption** (name, price). UC05 shows "price options" and UC06 "Chooses an option", and the `listing_options` table exists. **UrgentRequest has no expiry time**, although the five-minute expiry is the core rule: add postedAt and expiresAt. Payment could show uploadedAt and verifiedAt. |

---

## B. Fixes, ready to paste

### B1. Text corrections (find → replace)

1. **§1.0**: "for each of the 30 use cases" → "for each of the 29 use cases".
2. **§1.1**: "Buyers can also create an urgent request, which is an urgent request in a chosen category that stays open for five minutes and is shown to every available seller with a listing in that category."
   → "Buyers can also create an urgent request: a request for quick help in a chosen category, with the price the buyer will pay. It stays open for five minutes and is shown to every available seller with a listing in that category."
3. **§1.1**: "and send one price offer to matching urgent requests" → "and accept a matching urgent request at the buyer's price".
4. **§2.4**: "An urgent request must close to new offers five minutes after it is posted, and each seller may send only one offer for each urgent request."
   → "An urgent request must expire five minutes after it is posted, and only the first matching seller to accept it receives the order."
5. **§2.3**: "Phone notifications for urgent requests are supported on Google Chrome for Android."
   → "Phone notifications for urgent requests are designed for Google Chrome on Android and are delivered on a best-effort basis."
6. **§4.1**: replace the whole paragraph with NFR01–NFR04 (B4). This removes "urgent request offers".
7. **Revisions**: date 24/01/2027 → 24/11/2026 (or the actual completion date).
8. **UC03** postcondition 2: "The system displays a confirmation message." → "The student's account, buyer or seller record holds the new values."
9. **UC01** (recommended): Actor "Buyer, Seller" → "Buyer". Remove the Seller–UC01 line in the diagram. Keep the note about the seller role.
10. **UC14** step 3.0: "Enters the listing details" → "Enters the title, category, description, a price or price options, price unit and photo".
11. Delete the three comments on UC01.
12. §2.5: keep the PDF user manual and quick start guide only if you will deliver them. Otherwise keep just the in-system guidance sentence.

### B2. New §3.3 Functional Requirements

Put this after §3.2. **Fill in the Source column yourself** (e.g. Survey, Interview with sellers, Supervisor, Developer). Only you know where each requirement came from.

| ID | Requirement | UC | Priority | Source | Verified by |
|---|---|---|---|---|---|
| FR01 | The system shall let a student register with full name, matric number, UiTM student email and password, and create the account as Unverified. | UC01 | High | | Test |
| FR02 | The system shall email a six-digit OTP to the student after registration and whenever the student asks for a new one. | UC01 | High | | Test |
| FR03 | The system shall set the account to Verified when a correct, unexpired OTP is entered, and reject an incorrect or expired OTP. | UC01 | High | | Test |
| FR04 | The system shall let only Verified, non-suspended accounts log in, and log out a suspended student on their next request. | All | High | | Test |
| FR05 | The system shall display the student's name, UiTM email, matric number, meeting point, delivery notes, DuitNow QR, urgent request setting and notification setting. | UC02 | Medium | | Demonstration |
| FR06 | The system shall let a student change their name, meeting point and delivery notes, but not their UiTM email or matric number. | UC03 | Medium | | Test |
| FR07 | The system shall change a student's password only after the current password is entered correctly. | UC03 | Medium | | Test |
| FR08 | The system shall save an uploaded DuitNow QR image and give the student the seller role if they do not have it. | UC03 | High | | Test |
| FR09 | The system shall let a seller turn urgent requests on or off. | UC03 | Medium | | Test |
| FR10 | The system shall register a seller's device for urgent request notifications when the seller allows notifications. | UC03 | Medium | | Demonstration |
| FR11 | The system shall show a payment receipt only to the order's buyer, its seller and administrators. | UC04, UC28 | Medium | | Test |
| FR12 | The system shall list available listings with price, seller and rating, and hide paused, removed and deleted listings and listings of suspended sellers. | UC05 | High | | Test |
| FR13 | The system shall let a buyer search listings by keyword and filter them by category. | UC05 | High | | Test |
| FR14 | The system shall display a listing's details, price options, seller information and reviews. | UC05 | High | | Test |
| FR15 | The system shall create an order with the status Pending at the price of the listing or the chosen option, and reject orders for the buyer's own, paused or withdrawn listings. | UC06 | High | | Test |
| FR16 | The system shall list a buyer's orders by Open, Completed, Cancelled or All and display an order's details, seller, status and payment status. | UC07 | High | | Test |
| FR17 | The system shall let a buyer cancel an order that is Pending or Accepted and whose payment is not verified. | UC08 | Medium | | Test |
| FR18 | The system shall display the amount and the seller's DuitNow QR for an Accepted order, save the uploaded receipt, and record the payment as Pending. | UC09 | High | | Test |
| FR19 | The system shall let a buyer upload a new receipt after the seller rejects one. | UC09 | High | | Test |
| FR20 | The system shall set a Delivered order to Completed when the buyer confirms receipt. | UC10 | High | | Test |
| FR21 | The system shall save one review (1–5 stars, optional text) per Completed order and not allow it to be edited. | UC11 | Medium | | Test |
| FR22 | The system shall create an urgent request with a category, optional description and price, and expire it five minutes after posting. | UC12 | High | | Test |
| FR23 | The system shall send a phone notification about a new urgent request to matching sellers who enabled notifications, and show the buyer how many sellers match. | UC12 | High | | Demonstration |
| FR24 | The system shall list a buyer's urgent requests and display a request's status, time left, accepting seller and order. | UC13 | Medium | | Test |
| FR25 | The system shall let a seller create a listing with title, category, description, a price or price options, price unit and photo. | UC14 | High | | Test |
| FR26 | The system shall let a seller edit their own listing, except a listing removed by an administrator. | UC14 | High | | Test |
| FR27 | The system shall let a seller pause and resume their own listing. | UC14 | High | | Test |
| FR28 | The system shall let a seller delete their own listing after confirmation, hiding it from the marketplace while keeping its past orders. | UC14 | High | | Test |
| FR29 | The system shall list a seller's incoming orders by Needs attention, Open, Completed, Cancelled or All and display an order's buyer, meeting point, status and payment. | UC15 | High | | Test |
| FR30 | The system shall let a seller accept a Pending order (status Accepted) or decline it (status Cancelled). | UC16 | High | | Test |
| FR31 | The system shall let a seller verify a Pending payment, setting the payment to Verified and the order to In Progress, or reject the receipt. | UC17 | High | | Test |
| FR32 | The system shall let a seller mark an In Progress order as Delivered. | UC18 | High | | Test |
| FR33 | The system shall show a seller who has urgent requests turned on the live requests in their listing categories, excluding their own, soonest to expire first. | UC19 | High | | Test |
| FR34 | The system shall, when a seller accepts a live urgent request, close the request and create an Accepted order at the buyer's price, and reject the accept if the request has expired or was already accepted. | UC20 | High | | Test |
| FR35 | The system shall show administrators totals for student accounts, available listings, orders, order value, verified payments and live urgent requests, and the latest orders and requests. | UC21 | Medium | | Test |
| FR36 | The system shall let administrators list, filter and search accounts and view an account's identity, roles, status and activity. | UC22 | High | | Test |
| FR37 | The system shall let administrators verify, suspend or reinstate a student account, and not change administrator accounts. | UC23 | High | | Test |
| FR38 | The system shall let administrators search listings, remove a listing from the marketplace and restore it. | UC24 | Medium | | Test |
| FR39 | The system shall let administrators add, edit and delete categories, and refuse to delete a category used by listings or requests. | UC25 | High | | Test |
| FR40 | The system shall let administrators list and filter reviews by status and rating, including removed reviews. | UC26 | Medium | | Test |
| FR41 | The system shall let administrators remove a review, hiding it and excluding it from the seller's rating, and restore it. | UC27 | Medium | | Test |
| FR42 | The system shall let administrators search and view orders with their payment evidence and review, without changing them. | UC28 | Medium | | Test |
| FR43 | The system shall let administrators search and view urgent requests with price, timing, accepting seller and resulting order, without changing them. | UC29 | Medium | | Test |
| FR44 | The system shall ask for confirmation before declining an order, verifying or rejecting a payment, accepting an urgent request, deleting a listing or category, suspending an account, and removing a listing or review. | Several | High | | Test |

### B3. New §3.4 Business Rules

All values below are taken from the current code.

| ID | Rule |
|---|---|
| BR01 | Only emails ending in @student.uitm.edu.my can register. One account per email and per matric number. |
| BR02 | A matric number is exactly 10 digits. A name contains letters only (no digits). |
| BR03 | A password has at least 8 characters, including at least one letter and one digit. |
| BR04 | The verification OTP is 6 digits and expires 10 minutes after it is sent. |
| BR05 | Uploaded images must be JPG or PNG. Listing photos and DuitNow QR codes are at most 2 MB; payment receipts are at most 4 MB. |
| BR06 | A listing title is at most 150 characters and its description at most 2,000. A listing has either one price or 2–10 options with different names. Every price is between RM0.01 and RM9,999.99. |
| BR07 | Order quantity is 1–999 and order notes are at most 500 characters. A buyer cannot order their own listing. |
| BR08 | Order status moves Pending → Accepted → In Progress (when payment is verified) → Delivered → Completed. An order can be Cancelled only while Pending or Accepted with no verified payment. |
| BR09 | An order has at most one payment record. A rejected receipt is replaced by the buyer's new upload. |
| BR10 | An urgent request has a price of at least RM0.01 and a description of at most 1,000 characters. It expires five minutes after posting. It matches sellers who have urgent requests turned on and an available listing in its category. The first matching seller to accept it receives the order. |
| BR11 | A review has a rating of 1–5 and text of at most 1,000 characters. One review is allowed per Completed order, and it cannot be edited. |
| BR12 | A category name is unique and at most 100 characters. A category used by a listing or urgent request cannot be deleted. |
| BR13 | Removed or deleted listings and removed reviews are hidden, not erased, so order records stay complete. A suspended student's listings are hidden. |

### B4. Replace §4.1–4.3 with a numbered NFR table

Keep the §4.2 role list (Buyer/Seller/Admin) above the table.

| ID | Type | Requirement and acceptance condition | Verified by |
|---|---|---|---|
| NFR01 | Performance | With the seeded test data, the Home, listing, My orders, Selling and admin list pages each return in ≤ 2 seconds, measured in the browser's Network panel over five loads on the test server. | Measurement |
| NFR02 | Performance | The system serves 100 concurrent student sessions and 3 administrators with an average response time ≤ 2 seconds. | Load test (e.g. Apache JMeter, 100 threads) |
| NFR03 | Performance | A new urgent request is listed on Available work for every matching seller the next time that page loads. Phone notifications are best effort and not part of this condition. | Test |
| NFR04 | Performance | Admin lists show at most a fixed number of rows per page, so a long list does not load in full. | Inspection |
| NFR05 | Security | Every restricted page and action checks the user's role and ownership. A user outside the order, listing or role is refused. | Automated tests |
| NFR06 | Security | Passwords are stored hashed, every form carries a CSRF token, and payment receipts are kept in private storage with no public link. | Inspection, tests |
| NFR07 | Security | OTP attempts and resends are rate-limited, and a suspended student is logged out on their next request. | Tests |
| NFR08 | Privacy | Personal data (name, email, matric number, QR code, receipts) is collected only for running the marketplace and handled in line with the Personal Data Protection Act 2010. | Inspection |
| NFR09 | Usability | Five UiTM students who did not build SoSmart, using their own phones, complete the usability test tasks (register, place order, pay, create and accept an urgent request). At least 80% of tasks are completed without help, and the average SUS score is ≥ 68 (the published SUS average). | Usability test, SUS |
| NFR10 | Compatibility | All pages work in current Chrome, Edge and Firefox on desktop and on Android Chrome, from phone width (360 px) to desktop, without horizontal scrolling. | Demonstration |
| NFR11 | Availability | NA for Release 1.0: the system runs on a development server for testing and evaluation, so no uptime target is set. | NA |
| NFR12 | Reliability | Removing or deleting a listing or review never deletes its orders, payments or reviews. | Tests |
| NFR13 | Maintainability | The code follows Laravel MVC and consistent naming, and the full automated test suite passes on the MySQL test database before each release. | Test run |

> NFR02: keep it only if you will actually run a load test. Otherwise delete it, because an
> untested threshold fails checklist item 8.

### B5. Add a "Trigger" row to every use case (after Description)

UC03 also gets "Extends: UC02 View Profile" in its Includes/Notes row.

| UC | Trigger |
|---|---|
| UC01 | A UiTM student wants to join SoSmart. |
| UC02 | The student wants to check their account details. |
| UC03 | The student wants to change their details, password, QR code or settings. |
| UC04 | The buyer or seller needs to check the payment receipt of an order. |
| UC05 | The buyer is looking for a product or service. |
| UC06 | The buyer decides to buy a listing. |
| UC07 | The buyer wants to check an order's progress. |
| UC08 | The buyer no longer wants an order. |
| UC09 | The seller has accepted the buyer's order. |
| UC10 | The buyer has received the product or service. |
| UC11 | The buyer's order is Completed. |
| UC12 | The buyer needs help urgently. |
| UC13 | The buyer wants to know whether a seller accepted their request. |
| UC14 | The seller wants to offer a new product or service, or change an existing one. |
| UC15 | The seller wants to check the orders placed with them. |
| UC16 | A buyer places an order on the seller's listing. |
| UC17 | The buyer uploads a payment receipt. |
| UC18 | The seller hands over the product or finishes the service. |
| UC19 | The seller receives an urgent request notification or looks for urgent work. |
| UC20 | The seller finds a live urgent request they can do. |
| UC21 | The administrator logs in or wants an overview of activity. |
| UC22 | The administrator needs to find or check an account. |
| UC23 | An account needs to be verified, suspended or reinstated. |
| UC24 | The administrator finds or is told about an inappropriate listing. |
| UC25 | A category needs to be added, changed or removed. |
| UC26 | The administrator checks for abusive feedback. |
| UC27 | The administrator finds an abusive review. |
| UC28 | The administrator needs to check a transaction. |
| UC29 | The administrator needs to check an urgent request. |

### B6. §1.4 Document Conventions: add one sentence

"In the use case descriptions, an exception saying that input is 'rejected' means the system shows
a message explaining the problem and saves nothing; existing data stays unchanged."

### B7. §1.1 Product Scope: add an out-of-scope paragraph

"The following are outside the scope of Release 1.0: processing, holding or refunding money and
handling payment disputes; chat or messaging between buyers and sellers; delivery tracking or
courier services; native Android or iOS applications; users without a UiTM student email; and
administrators creating, editing or deleting user accounts, orders or payments."

(If the report keeps "communicate between buyers and sellers", either remove it from the report or
explain that communication happens through order notes and the meeting point.)

### B8. Table 1 and references

- Add: **MPP** (Majlis Perwakilan Pelajar), **PDPA** (Personal Data Protection Act 2010),
  **CSRF** (Cross-Site Request Forgery), **RM** (Ringgit Malaysia), **SUS** (System Usability
  Scale), **FR / NFR / BR** (Functional / Non-functional Requirement, Business Rule), and
  **Item** (a product or service listing).
- Rewrite "Respondent survey" as a full reference: survey title, month and year, number of
  respondents.
- Rewrite "Owner Tele group and MPP" with who was interviewed, the group name and the date.
- If you use NFR09, add: Brooke, J. (1996). SUS: A "quick and dirty" usability scale. In
  *Usability Evaluation in Industry* (pp. 189–194). Taylor & Francis.

### B9. §5 Other Requirements

Replace "Not applicable" with: "Legal: personal data is handled under the Personal Data Protection
Act 2010 (NFR08). Language: the interface is in English only, because all users are UiTM students.
No other requirements apply to Release 1.0."

### B10. §2.6: split into two lists

**Assumptions:** device with a modern browser and internet; an active UiTM student email; each
seller has a DuitNow QR and checks their bank before verifying; administrators maintain categories
and check content regularly.
**Dependencies:** SMTP email service (registration cannot finish without it); browser Web Push
support and the seller's permission (best effort; Available work is the fallback); server storage
for photos, QR images and receipts; regular database backups.

### B11. Figures

- Replace the Figure 1 clip art with a SoSmart diagram (browser ⇄ HTTPS ⇄ Laravel web server ⇄
  MySQL, plus SMTP email server and Web Push service). Caption: "Figure 1: SoSmart operating
  environment".
- Caption the use case diagram "Figure 2: SoSmart use case diagram" and the class diagram
  "Figure 3: SoSmart domain class diagram". The AD and SSD headings already identify those
  figures.
