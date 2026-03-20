# 📋 AstroRestro v2 - Task Tracker & Project Context

## 🎯 Core Project Context
**AstroRestro** is an Enterprise-Grade Multi-Branch Restaurant Operating System. It is designed for a single entity owning multiple outlets, providing centralized management with localized branch operations. It follows a **Hybrid Model** (Internal POS/KDS + Public Storefront) with granular **Feature Toggles**.

---

## 🛠️ Tech Stack
- **Framework:** Laravel 12
- **Frontend:** TALL Stack (Tailwind 4, Alpine.js, Laravel, Livewire 3)
- **Components:** DaisyUI 5 (Latest)
- **Architecture:** Branch-scoped database, Service layer logic, High-performance caching.

---

## 🚦 Feature Roadmap & Status

### 1. Foundation & Multi-Branch Core
- [x] Base Laravel 12 + Livewire 3 Setup
- [x] Multi-Branch Scoped Database (`BranchScoped` Trait)
- [x] Spatie Roles & Permissions (Super Admin, Manager, Cashier, etc.)
- [x] Master Feature Toggle System (with Caching)
- [x] Public/Internal Layout Separation

### 2. Admin Management Suite
- [x] Global Category CRUD
- [x] Global Product Catalog (Veg/Non-Veg, Base Pricing)
- [x] Branch Management (Outlet contact, address, GST)
- [x] Tax Rate Configuration (GST/VAT mapping)
- [x] Dynamic Feature Toggle UI
- [x] **Audit Logs** (Track price change/cancels/stock updates)
- [x] **Razorpay Webhooks** (Asynchronous payment safety)
- [x] **Branch-Specific Tax** (Refactored global tax to branch level)
- [x] **System Bot User** (Proper attribution for online orders)
- [x] **Expense Tracking** (Fixed/Variable costs per branch)

### 3. Internal Operations (Internal Software)
- [x] Interactive POS Terminal (Cart, Table selection, Search)
- [x] Order State Machine (Pending -> Preparing -> Ready -> Served)
- [x] KDS (Kitchen Display System) - Real-time queue with auto-refresh
- [x] **POS Adaptivity** (Update internal POS to honor toggles)
- [x] **Token System** (Generate tokens for QSR orders)
- [x] **Table Timers** (Visual indicator of occupancy duration)
- [ ] **Split Billing** (Split by item or amount) - *PENDING*

### 4. Inventory & Recipes (BOM)
- [x] Raw Material Management (Inventory Items)
- [x] Recipe Builder (Map Product -> Ingredients)
- [x] Automatic Stock Deduction on Order Confirm
- [x] Low Stock Alerts (Visual indicators)
- [x] Inventory Transaction Logs (Audit Trail)

### 5. Customer Experience (Full E-com Storefront)
- [x] Outlet Discovery Landing Page
- [x] Branch-Specific Digital Menu
- [x] Public Cart System (Session-based)
- [x] **Modular Checkout Flow** (Adapts to Delivery/Pickup settings)
- [x] **Online Order Tracking** (Customer view of KDS status)
- [x] **Online Payments** (Razorpay/Stripe Integration)
- [x] **Pre-Dine-in Booking** (Table Reservation System)

### 6. System & Hardware
- [x] **Printer Engine** (ESC/POS for Thermal Bill/KOT)
- [ ] **Offline Billing Mode** (PWA + Sync logic) - *PENDING*
- [x] **Analytics (Z-Report)** (Daily closing summary)

---

## 🏗️ Next Immediate Tasks:
1.  **Split Billing:** Implement item-wise and amount-wise bill splitting logic in POS.
2.  **Online Order Tracking:** Create a public page for customers to track their order status live from KDS.
3.  **Expense Tracking:** Basic module to record branch expenses.
