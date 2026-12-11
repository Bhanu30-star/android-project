# MANDIO Business Dashboard — Workflow & System Guide

> **Who this guide is for:** Both **non-technical users** (business owners, accountants, managers) and **new developers** joining the MANDIO project.  
> Every section starts in plain English with a focus on **how work flows**, followed by a **Developer Notes** block with exact screens, data read/written, validations, and module dependencies.  
> Anything not directly verified in the inspected codebase is marked **`To be confirmed`**.

---

## Table of Contents

1. [Core Terms (Explained Once)](#1-core-terms-explained-once)
2. [How the Whole System Connects (Master Effects Table)](#2-how-the-whole-system-connects-master-effects-table)
3. [8 Core Business Workflows (Step-by-Step + Flowcharts)](#3-8-core-business-workflows-step-by-step--flowcharts)
   - [3.1 Workflow: Purchase (Add Stock & Credit List)](#31-workflow-purchase-add-stock--credit-list)
   - [3.2 Workflow: Stock Transfer to FSE](#32-workflow-stock-transfer-to-fse)
   - [3.3 Workflow: Invoice & Receipt](#33-workflow-invoice--receipt)
   - [3.4 Workflow: Credit Note (Sales Return)](#34-workflow-credit-note-sales-return)
   - [3.5 Workflow: Debit Note (Purchase Return)](#35-workflow-debit-note-purchase-return)
   - [3.6 Workflow: E-Way Bill](#36-workflow-e-way-bill)
   - [3.7 Workflow: E-Invoice](#37-workflow-e-invoice)
   - [3.8 Workflow: Day Close (DSR & FSE Day End)](#38-workflow-day-close-dsr--fse-day-end)
4. [Module-by-Module Guide (User Theory + Developer Notes)](#4-module-by-module-guide-user-theory--developer-notes)
   - [4.1 Users, Roles & Navigation](#41-users-roles--navigation)
   - [4.2 Dashboard Home & Business Detail](#42-dashboard-home--business-detail)
   - [4.3 Profile, Bank/UPI, Plan Renewal, WhatsApp & Help](#43-profile-bankupi-plan-renewal-whatsapp--help)
   - [4.4 Loans & Liabilities](#44-loans--liabilities)
   - [4.5 Master (FSE, Buyer/Seller, Beat, Discounts, Note Ledgers)](#45-master-fse-buyerseller-beat-discounts-note-ledgers)
   - [4.6 Product Master, Add Payout & Waste/Damage Stock](#46-product-master-add-payout--wastedamage-stock)
   - [4.7 Purchase & Supplier Credit List](#47-purchase--supplier-credit-list)
   - [4.8 Debit Note & Purchase Return](#48-debit-note--purchase-return)
   - [4.9 Stock Requests & Executive Stock Transfers](#49-stock-requests--executive-stock-transfers)
   - [4.10 Generate Invoice, Quotations & All Invoices](#410-generate-invoice-quotations--all-invoices)
   - [4.11 Sales Return & Credit Note](#411-sales-return--credit-note)
   - [4.12 Generate Receipt & Receipt Book](#412-generate-receipt--receipt-book)
   - [4.13 Multi Recharge & Payout Invoice](#413-multi-recharge--payout-invoice)
   - [4.14 E-Way Bill & E-Invoice](#414-e-way-bill--e-invoice)
   - [4.15 DSR (Collection DSR & Stock DSR)](#415-dsr-collection-dsr--stock-dsr)
   - [4.16 Report Hub 360 & Cash/Bank/Expense](#416-report-hub-360--cashbankexpense)
   - [4.17 E-Commerce Mode](#417-e-commerce-mode)
5. [Worked Calculation Examples](#5-worked-calculation-examples)
6. [Glossary](#6-glossary)
7. [FAQ (15 Common Questions)](#7-faq-15-common-questions)
8. [Unclear / To Be Confirmed Items](#8-unclear--to-be-confirmed-items)

---

## 1. Core Terms (Explained Once)

Before reading the workflows, learn these basic terms once—we will use them throughout the guide:

- **Distributor:** The business owner / main account running the MANDIO web dashboard.
- **FSE (Field Sales Executive / FOS):** A salesperson on the ground who carries stock, visits shops, creates orders/bills, and collects money.
- **Party (Buyer / Seller):** Any business or person you trade with—a **Buyer / Retailer** (customer you sell to) or a **Seller / Supplier** (vendor you buy from).
- **Beat:** A fixed route or area of shops assigned to an FSE.
- **Warehouse Closing Stock:** Physical stock currently sitting in your main warehouse (separate from stock held by FSEs).
- **FSE Stock:** Physical stock currently carried by your FSEs.
- **Total Stock:** `Warehouse Closing Stock + FSE Stock`.
- **IMEI / Serial No:** A unique barcode/number on an individual unit (such as a phone or electronic item) so each piece is tracked separately.
- **HSN Code:** A standard government product code required on GST bills.
- **GST (CGST / SGST / IGST):** Goods & Services Tax. Same-state sales split tax into **CGST + SGST**; out-of-state sales charge **IGST**.
- **Inclusive vs Exclusive Tax:** **Inclusive** means GST is already inside the item's price; **Exclusive** means GST is added on top of the item's price.
- **TCS (Tax Collected at Source):** An extra tax amount **added** to a bill total.
- **TDS (Tax Deducted at Source):** A tax amount **subtracted** from a bill total.
- **Credit Note:** A document issued to a **customer** when they return goods or get a price reduction; it lowers what they owe you.
- **Debit Note:** A document issued to a **supplier** when you return goods or claim a price reduction; it lowers what you owe them.
- **E-Way Bill:** An electronic government transport permit required when moving goods above the GST threshold.
- **E-Invoice & IRN:** Registering a B2B GST invoice on the government portal to receive an official **IRN** (Invoice Reference Number) and QR code.
- **DSR (Daily Sales Report):** Your daily operational summary for collections (`Collection DSR`) and inventory (`Stock DSR`), including opening and closing the business day.

---

## 2. How the Whole System Connects (Visual Diagrams + Master Effects Table)

Every action in MANDIO affects up to three things: **Stock**, **Party Balance** (who owes whom), and **Cash / Bank**.

### 2.1 Big-Picture System Map (Start Here)

```mermaid
flowchart TB
    classDef setup fill:#eff6ff,stroke:#2563eb,color:#1e3a8a,stroke-width:2px
    classDef stockIn fill:#ecfdf5,stroke:#059669,color:#065f46,stroke-width:2px
    classDef stockOut fill:#fff7ed,stroke:#ea580c,color:#9a3412,stroke-width:2px
    classDef gst fill:#f5f3ff,stroke:#7c3aed,color:#4c1d95,stroke-width:2px
    classDef close fill:#f0f9ff,stroke:#0284c7,color:#0c4a6e,stroke-width:2px

    subgraph SETUP["1. ONE-TIME & MASTER SETUP"]
        P["Profile & Bank/UPI"]:::setup
        M["Master: FSE, Parties, Beats"]:::setup
        PR["Product Master (HSN, GST %, Prices)"]:::setup
    end

    subgraph BUY["2. BUYING & STOCK IN"]
        PUR["Purchase -> Add Stock"]:::stockIn
        CL["Credit List (Supplier Due)"]:::stockOut
    end

    subgraph INV["3. INVENTORY POOLS"]
        WH["Warehouse Closing Stock"]:::stockIn
        FSE["FSE Stock (Field Team)"]:::setup
        DMG["Waste / Damage Stock (-)"]:::stockOut
    end

    subgraph SELL["4. SELLING, RETURNS & MONEY"]
        SI["Generate Invoice / Quotation"]:::stockOut
        SR["Sales Return / Credit Note"]:::stockIn
        DN["Debit Note (Supplier Return)"]:::stockOut
        RC["Generate Receipt (Cash/Bank)"]:::stockIn
    end

    subgraph GOV["5. GST & DAILY CLOSING"]
        EW["E-Way Bill & E-Invoice"]:::gst
        DSR["Collection DSR & Stock DSR (Day Open / Close)"]:::close
        REP["Report Hub 360 & Cash/Bank"]:::close
    end

    SETUP --> BUY
    PUR -->|"Stock +"| WH
    PUR -->|"If Credit"| CL
    WH <-->|"Pending Request / Transfer / Return"| FSE
    WH -->|"Damage -"| DMG
    WH -->|"Sale -"| SI
    FSE -->|"Field Sale -"| SI
    SI -->|"Customer Returns Stock +"| SR
    WH -->|"Return to Supplier -"| DN
    SI -->|"Collect Payment"| RC
    SR -->|"Adjust Credit Note"| RC
    SI --> EW
    DN --> EW
    SI & RC & PUR & WH --> DSR
    DSR --> REP
```

### 2.2 How Stock Moves (Why Total Stock Splits Into Warehouse + FSE)

```mermaid
flowchart LR
    classDef add fill:#ecfdf5,stroke:#059669,color:#065f46,stroke-width:2px
    classDef pool fill:#eff6ff,stroke:#2563eb,color:#1e3a8a,stroke-width:2px
    classDef sub fill:#fef2f2,stroke:#dc2626,color:#991b1b,stroke-width:2px
    classDef warn fill:#fffbeb,stroke:#d97706,color:#92400e,stroke-width:2px

    ADD["Purchase (+)<br/>FSE Return (+)<br/>Sales Return / Credit Note (+)"]:::add --> WH["WAREHOUSE<br/>CLOSING STOCK"]:::pool
    WH -->|"Transfer to FSE"| FSE["FSE STOCK<br/>(Held by Sales Executive)"]:::pool
    WH -->|"Warehouse Sale (-)<br/>Waste / Damage (-)<br/>Supplier Debit Note (-)"| OUT1["Stock Leaves Warehouse"]:::sub
    FSE -->|"Field Sale (-)"| OUT2["Stock Sold to Retailer"]:::sub
    WH -.->|"Total Stock = Warehouse + FSE"| TOT["TOTAL STOCK"]:::pool
    WH -->|"Debit Note Cap Check"| CAP["Max Returnable = min(Warehouse Stock, Party Returnable)"]:::warn
```

### 2.3 How Money & Party Balances Flow

```mermaid
flowchart LR
    classDef plus fill:#ecfdf5,stroke:#059669,color:#065f46,stroke-width:2px
    classDef minus fill:#fef2f2,stroke:#dc2626,color:#991b1b,stroke-width:2px
    classDef box fill:#f8fafc,stroke:#334155,color:#0f172a,stroke-width:2px

    CUST["CUSTOMER DUE<br/>(To Collect)"]:::box
    SUPP["SUPPLIER DUE<br/>(To Pay)"]:::box
    BANK["CASH IN HAND &<br/>CASH AT BANK"]:::box

    INV["Credit Invoice"]:::plus -->|"Increases Due +"| CUST
    REC["Generate Receipt"]:::plus -->|"Reduces Due -"| CUST
    CN["Credit Note"]:::plus -->|"Reduces Due -"| CUST
    REC -->|"Money Received +"| BANK

    CPUR["Credit Purchase"]:::minus -->|"Increases Payable +"| SUPP
    PAY["Pay via Credit List"]:::minus -->|"Reduces Payable -"| SUPP
    DN["Debit Note"]:::plus -->|"Reduces Payable -"| SUPP
    PAY -->|"Money Paid -"| BANK
    EXP["Expense Master"]:::minus -->|"Money Paid -"| BANK
```

### 2.4 Master Effects Table

Every action in MANDIO affects up to three things: **Stock**, **Party Balance** (who owes whom), and **Cash / Bank**.

| Action | Warehouse Stock | FSE Stock | Party Balance | Cash / Bank |
| :--- | :--- | :--- | :--- | :--- |
| **Purchase (Paid)** | **Increases (+)** | No change | No change (paid) | **Decreases (-)** |
| **Purchase (Credit)** | **Increases (+)** | No change | **Payable to Supplier (+)** | No change |
| **Pay Supplier (Credit List)** | No change | No change | **Payable to Supplier (-)** | **Decreases (-)** |
| **Transfer Stock to FSE** | **Decreases (-)** | **Increases (+)** | No change | No change |
| **FSE Returns Stock** | **Increases (+)** | **Decreases (-)** | No change | No change |
| **Sales Invoice (Paid)** | **Decreases (-)** *(or FSE Stock)* | *(if FSE sale)* | No change (paid) | **Increases (+)** |
| **Sales Invoice (Credit)** | **Decreases (-)** *(or FSE Stock)* | *(if FSE sale)* | **Receivable from Customer (+)** | No change |
| **Generate Receipt** | No change | No change | **Receivable from Customer (-)** | **Increases (+)** |
| **Sales Return (Credit Note w/ Stock)** | **Increases (+)** | No change | **Customer Credit (+)** / Receivable (-) | No change |
| **Direct Credit Note (No Stock)** | No change | No change | **Customer Credit (+)** / Receivable (-) | No change |
| **Purchase Return (Debit Note w/ Stock)** | **Decreases (-)** | No change | **Payable to Supplier (-)** | No change |
| **Direct Debit Note (No Stock)** | No change | No change | **Payable to Supplier (-)** | No change |
| **Waste / Damage Stock** | **Decreases (-)** | No change | No change | No change |
| **Expense Entry** | No change | No change | No change | **Decreases (-)** |

---

## 3. 8 Core Business Workflows (Step-by-Step + Flowcharts)

### 3.1 Workflow: Purchase (Add Stock & Credit List)

**When to use:** You receive goods and a purchase bill from your supplier.

```mermaid
flowchart LR
    classDef step fill:#eff6ff,stroke:#2563eb,color:#1e3a8a,stroke-width:1.5px
    classDef dec fill:#fffbeb,stroke:#d97706,color:#92400e,stroke-width:1.5px
    classDef good fill:#ecfdf5,stroke:#059669,color:#065f46,stroke-width:2px
    classDef due fill:#fff7ed,stroke:#ea580c,color:#9a3412,stroke-width:2px

    A["1. Supplier Sends<br/>Goods & Bill"]:::step --> B["2. Open Purchase<br/>-> Add Stock"]:::step
    B --> C["3. Select Supplier,<br/>Bill No & Date"]:::step
    C --> D["4. Add Products, Qty,<br/>Rate & IMEIs"]:::step
    D --> E["5. Add Labour, Freight,<br/>Other Exp & TCS"]:::step
    E --> F{"6. Payment Mode?"}:::dec
    F -->|"Cash / Cheque / Online"| G["Save Purchase:<br/>Warehouse Stock +<br/>Cash / Bank -"]:::good
    F -->|"Credit"| H["Save Purchase:<br/>Warehouse Stock +<br/>Credit List Due +"]:::due
    H --> I["7. Later: Pay via<br/>Purchase -> Credit List"]:::good
```

**Numbered Steps:**
1. Open **Purchase → Add Stock**.
2. Search and select the **Supplier (Party)**, and enter their **Bill No** and **Bill Date**.
3. Add each purchased product with **Qty**, **Price**, and **IMEI/Serial numbers** (if tracked).
4. Enter any **Labour Charges**, **Freight Charges**, **Other Expenses**, and **TCS**.
5. Choose **Payment Mode** (Cash, Cheque, Online/Bank with Deposit Bank & Txn/Cheque details, or Credit with Credit Days).
6. Submit. Warehouse stock increases immediately; if Credit was chosen, the unpaid bill appears in **Purchase → Credit List**.

---

### 3.2 Workflow: Stock Transfer to FSE

**When to use:** Your FSE needs goods to sell in the market—either they requested stock from the field, or you are assigning stock directly.

```mermaid
flowchart LR
    classDef step fill:#eff6ff,stroke:#2563eb,color:#1e3a8a,stroke-width:1.5px
    classDef dec fill:#fffbeb,stroke:#d97706,color:#92400e,stroke-width:1.5px
    classDef good fill:#ecfdf5,stroke:#059669,color:#065f46,stroke-width:2px
    classDef bad fill:#fef2f2,stroke:#dc2626,color:#991b1b,stroke-width:1.5px

    A["1. FSE Requests Stock<br/>from Field"]:::step --> B["2. Appears in<br/>Pending Request"]:::step
    B --> C["3. Distributor Checks Qty<br/>& Picks IMEIs"]:::step
    C --> D{"4. Approve or Cancel?"}:::dec
    D -->|"Approve"| E["Warehouse Stock -<br/>FSE Stock +"]:::good
    D -->|"Cancel"| F["Logged in<br/>Cancelled Request"]:::bad
    G["Direct Push:<br/>Executive Stock Transferred"]:::step --> E
    E --> H["Recorded in Stock Transferred<br/>& Stock DSR"]:::good
```

**Numbered Steps:**
1. For FSE-initiated requests, open **Request Master → Pending Request**.
2. Check the requested items, adjust approved **Qty** if needed, and pick **IMEIs** (for serialized items).
3. Click **Approve** (moves to **Stock Transferred**) or **Cancel** (moves to **Cancelled Request**).
4. Alternatively, to push stock directly without a request, open **Request Master → Executive Stock Transferred**, choose the **Sales Executive**, add products/IMEIs, and submit.

---

### 3.3 Workflow: Invoice & Receipt

**When to use:** You sell goods to a customer and later (or immediately) collect payment.

```mermaid
flowchart LR
    classDef step fill:#eff6ff,stroke:#2563eb,color:#1e3a8a,stroke-width:1.5px
    classDef dec fill:#fffbeb,stroke:#d97706,color:#92400e,stroke-width:1.5px
    classDef good fill:#ecfdf5,stroke:#059669,color:#065f46,stroke-width:2px
    classDef out fill:#fff7ed,stroke:#ea580c,color:#9a3412,stroke-width:2px

    A["1. Open Generate Invoice"]:::step --> B["2. Select Party, Date<br/>& Inclusive/Exclusive Tax"]:::step
    B --> C["3. Add Items, Qty,<br/>Discount & TCS"]:::step
    C --> D{"4. Save As?"}:::dec
    D -->|"Quotation"| E["Saved as Estimate<br/>(Stock Unchanged)"]:::step
    E -->|"Convert Later"| F["Convert Quotation<br/>to Invoice"]:::step
    D -->|"Final Invoice"| G["Stock - &<br/>Customer Due +"]:::out
    F --> G
    G --> H["5. Open Generate Receipt"]:::step
    H --> I["6. Pick Customer &<br/>Unpaid Bills"]:::step
    I --> J["7. Cash / Cheque / UPI<br/>+ Deposit Bank"]:::step
    J --> K["Customer Due - &<br/>Cash / Bank +"]:::good
```

**Numbered Steps:**
1. Open **Generate Invoice**, choose the **Customer (Party)**, **Invoice Date**, **Invoice Type**, and **Tax Preference** (Inclusive or Exclusive).
2. Add products, quantities, discounts, and any TCS, then save (or save as a **Quotation** first and convert it later).
3. To collect payment, open **Generate Receipt**, pick the **Customer**, select the pending bill(s) or enter an advance amount, choose **Payment Mode** (Cash / Cheque / Online + Deposit Bank), and submit.
4. Print or download PDFs anytime from **Invoice → All Invoices** and **Receipt Book**.

---

### 3.4 Workflow: Credit Note (Sales Return)

**When to use:** A customer returns physical goods (**Return Stock**) or needs a money/scheme adjustment (**Direct Credit Note**).

```mermaid
flowchart LR
    classDef step fill:#eff6ff,stroke:#2563eb,color:#1e3a8a,stroke-width:1.5px
    classDef dec fill:#fffbeb,stroke:#d97706,color:#92400e,stroke-width:1.5px
    classDef good fill:#ecfdf5,stroke:#059669,color:#065f46,stroke-width:2px
    classDef bad fill:#fef2f2,stroke:#dc2626,color:#991b1b,stroke-width:2px

    A["1. Open Invoice<br/>-> Sales Return"]:::step --> B["2. Select Customer,<br/>Bill Date & Tax Type"]:::step
    B --> C{"3. Return Mode?"}:::dec
    C -->|"Return Stock"| D["Pick Returned Items,<br/>Qty & IMEIs"]:::step
    C -->|"Direct Credit Note"| E["Enter Total Amount<br/>Directly (No Stock)"]:::step
    D --> F["4. Enter TCS (+) & TDS (-)"]:::step
    E --> F
    F --> G{"5. Net = Total + TCS - TDS >= 0?"}:::dec
    G -->|"No (< 0)"| H["Blocked:<br/>Reduce TDS"]:::bad
    G -->|"Yes (>= 0)"| I["6. Save Credit Note:<br/>Stock + (if Return Stock)<br/>Customer Credit +"]:::good
    I --> J["7. Adjust Against Invoice<br/>in Credit Note Detail / Receipt"]:::good
```

**Numbered Steps:**
1. Open **Invoice → Sales Return**.
2. Select the **Customer (Party)**, Bill Date, Original Bill No/Date, and Tax Type.
3. Choose **Return Stock** (select returned items/quantities) or **Direct Credit Note** (enter Total Amount).
4. Enter **TCS (+)** and **TDS (-)** if applicable. Confirm **Net Amount** (`Total + TCS - TDS`) is `0` or higher.
5. Submit. Stock increases (if Return Stock), and the credit balance appears in **Master → Credit Note Detail**.

---

### 3.5 Workflow: Debit Note (Purchase Return)

**When to use:** You return unsold/damaged goods to your supplier (**Return Stock**) or claim a price/scheme adjustment (**Direct Debit Note**).

```mermaid
flowchart LR
    classDef step fill:#eff6ff,stroke:#2563eb,color:#1e3a8a,stroke-width:1.5px
    classDef dec fill:#fffbeb,stroke:#d97706,color:#92400e,stroke-width:1.5px
    classDef good fill:#ecfdf5,stroke:#059669,color:#065f46,stroke-width:2px
    classDef bad fill:#fef2f2,stroke:#dc2626,color:#991b1b,stroke-width:2px

    A["1. Open Purchase<br/>-> Generate Debit Note"]:::step --> B["2. Select Supplier (Party)"]:::step
    B --> C{"3. Return Mode?"}:::dec
    C -->|"Return Stock"| D["System Checks:<br/>min(Warehouse Stock, Party Returnable)"]:::dec
    D -->|"Available > 0"| E["Pick Qty / IMEIs<br/>Up to Cap"]:::step
    D -->|"Available = 0"| F["Out of Stock:<br/>Cannot Exceed Live Stock"]:::bad
    C -->|"Direct Debit Note"| G["Enter Total Amount<br/>Directly (No Stock)"]:::step
    E --> H["4. Enter TCS (+) & TDS (-)"]:::step
    G --> H
    H --> I{"5. Net = Total + TCS - TDS >= 0?"}:::dec
    I -->|"No (< 0)"| J["Blocked: Reduce TDS"]:::bad
    I -->|"Yes (>= 0)"| K["6. Save Debit Note:<br/>Warehouse Stock - (if Return)<br/>Supplier Payable -"]:::good
```

**Numbered Steps:**
1. Open **Purchase → Generate Debit Note**.
2. Select the **Supplier (Party)**.
3. Choose **Return Stock** (pick products up to the allowed returnable quantity) or **Direct Debit Note** (enter Total Amount).
4. Enter **TCS (+)** and **TDS (-)**, confirm **Net Amount >= 0**, and submit.
5. Warehouse stock decreases (for Return Stock) and your payable balance to the supplier is reduced; the note is tracked in **Debit Note Detail**.

---

### 3.6 Workflow: E-Way Bill

**When to use:** You are transporting goods under a Sales Invoice or Debit Note and need a government E-Way Bill.

```mermaid
flowchart LR
    classDef gst fill:#f5f3ff,stroke:#7c3aed,color:#4c1d95,stroke-width:1.5px
    classDef dec fill:#fffbeb,stroke:#d97706,color:#92400e,stroke-width:1.5px
    classDef good fill:#ecfdf5,stroke:#059669,color:#065f46,stroke-width:2px
    classDef bad fill:#fef2f2,stroke:#dc2626,color:#991b1b,stroke-width:2px

    A["1. Save Credentials<br/>in E-Way Profile"]:::gst --> B["2. Open Invoice<br/>-> Generate E-Way"]:::gst
    B --> C["3. Pick Sales Invoice<br/>or Debit Note"]:::gst
    C --> D["4. Verify Seller/Buyer<br/>GSTIN, Pincode & HSN"]:::gst
    D --> E["5. Enter Supply Type,<br/>Txn Type & Vehicle No"]:::gst
    E --> F{"6. Submit to Portal"}:::dec
    F -->|"Success"| G["E-Way Bill Saved<br/>in E-Way History"]:::good
    F -->|"Failed"| H["Logged in E-Way Error List<br/>-> Fix & Retry"]:::bad
```

**Numbered Steps:**
1. Save your E-Way portal login in **E-Way Profile**.
2. Open **Invoice → Generate E-Way** (or **E-Way Debit Note Invoices**) and select the bill.
3. Verify Seller & Buyer GSTIN, Pincode, State Code, and product HSN/tax totals.
4. Select Supply Type (`Outward`/`Inward`), Transaction Type (`Regular`, `Bill To - Ship To`, etc.), and Transporter/Vehicle details, then submit.
5. View completed E-Way Bills in **E-Way History** or fix failures in **E-Way Error List**.

---

### 3.7 Workflow: E-Invoice

**When to use:** You need an official government **IRN** and QR code for B2B GST invoices.

```mermaid
flowchart LR
    classDef gst fill:#f5f3ff,stroke:#7c3aed,color:#4c1d95,stroke-width:1.5px
    classDef dec fill:#fffbeb,stroke:#d97706,color:#92400e,stroke-width:1.5px
    classDef good fill:#ecfdf5,stroke:#059669,color:#065f46,stroke-width:2px
    classDef bad fill:#fef2f2,stroke:#dc2626,color:#991b1b,stroke-width:2px

    A["1. Save E-Invoice Creds<br/>in Profile"]:::gst --> B["2. Click E Button<br/>in Top Bar"]:::gst
    B --> C["3. Pick Date -> View<br/>Pending Tab / Upload"]:::gst
    C --> D["4. Verify Reverse Charge<br/>& IGST on Intra"]:::gst
    D --> E["5. Submit -> Moves to<br/>In Process (or Hold)"]:::gst
    E --> F{"6. IRP Result?"}:::dec
    F -->|"Success"| G["IRN & QR Generated<br/>-> E-Invoice History"]:::good
    F -->|"Failed"| H["E-Invoice Error List<br/>-> Fix & Retry"]:::bad
```

**Numbered Steps:**
1. Save your E-Invoice credentials in **Profile** (this unlocks the **E** shortcut button in the top bar).
2. Click **E**, pick the date, and review bills in the **Pending** tab (or bulk-upload via **E-Invoice Upload**).
3. Check **Reverse Charge** and **IGST on Intra** if opening a single bill, or select multiple bills and submit.
4. Track processing in **In Process** (or pause in **Hold**), view completed IRNs in **E-Invoice History**, and resolve failures in **E-Invoice Error List**.

---

### 3.8 Workflow: Day Close (DSR & FSE Day End)

**When to use:** At the start and end of every business day to lock daily stock and verify collections.

```mermaid
flowchart LR
    classDef step fill:#f0f9ff,stroke:#0284c7,color:#0c4a6e,stroke-width:1.5px
    classDef work fill:#eff6ff,stroke:#2563eb,color:#1e3a8a,stroke-width:1.5px
    classDef good fill:#ecfdf5,stroke:#059669,color:#065f46,stroke-width:2px

    A["1. Morning: Open<br/>Collection / Stock DSR"]:::step --> B["2. Click Day Open<br/>(Today's Date Only)"]:::good
    B --> C["3. All Day: Purchases,<br/>Transfers, Sales, Receipts"]:::work
    C --> D["4. Evening: Check Sales<br/>Executive Day End"]:::step
    D --> E["5. Verify Collection DSR<br/>& Stock DSR Tables"]:::step
    E --> F["6. Export Excel / PDF<br/>& Click Day Close"]:::good
```

**Numbered Steps:**
1. Open **DSR → Collection DSR** or **DSR → Stock DSR** for today's date and click **Day Open** (if not yet opened).
2. At day end, review **Sales Executive Day End** to verify each FSE's cash and stock.
3. Check **Collection DSR** and **Stock DSR** tables for today and download Excel/PDF backups if desired.
4. Click **Day Close (Day End)** and confirm.

---

## 4. Module-by-Module Guide (User Theory + Developer Notes)

### 4.1 Users, Roles & Navigation

- **Purpose:** Controls who logs into the web dashboard and switches between Standard Distributor mode and E-Commerce mode.
- **Who uses it:** Distributor (web login), FSE (created in Master; field app screens: `To be confirmed`), Admin (platform-level rules: `To be confirmed`).
- **Steps:** Log in via `/login` or `/qrlogin`; the app verifies the session and loads either the standard `AppSidebar` + `Navbar` or `EcommSidebar` + `Navbar2`.
- **What changes in the system:** Sets authenticated user session and `ecommerceEnabled` flag; if subscription expires, `PlanExpiryModal` prompts renewal.
- **Common mistakes:** Expecting different menu locks per role in the web UI—all authenticated web users currently see the same Distributor menu structure.

> **Developer Notes**
> - **Main screens:** `src/pages/login`, `src/pages/signup`, `src/pages/qrlogin`, `src/components/routes/ProtectedRoute.tsx`, `src/pages/layout.tsx`, `src/components/app-sidebar.tsx`, `src/components/navbar.tsx`.
> - **Data read/written:** Reads JWT & auth state (`src/redux/features/auth/authSlice.ts` storing `user_session`, `distributor_id`, `user_id`, `user_role`, `login_type`, `ecommerceEnabled`). Calls `POST /logout` on sign-out.
> - **Validations:** `ProtectedRoute` waits for `authLoading`, then redirects to `/login` if `!isAuthenticated`. No `user_role` route gating exists in `ProtectedRoute.tsx` or `app-sidebar.tsx` (role-based backend rules: `To be confirmed`).
> - **Affects:** Wraps all protected routes across the dashboard.

---

### 4.2 Dashboard Home & Business Detail

- **Purpose:** Gives a live overview of sales, purchases, receivables, payables, cash/bank balances, FSE performance, targets, and low stock.
- **Who uses it:** Distributor (`Admin / FSE permissions: To be confirmed`).
- **Steps:** Open `/` (Dashboard) and pick a date range, or open **Business Detail** and switch across its 5 tabs (*Stock*, *Sales Executive*, *Purchase Sale Target FTD/MTD*, *Low Stock List*, *FTD/MTD/YTD Sale*). Open **Sales Executive Day End** to review FSE closing details.
- **What changes in the system:** Read-only analytics and summaries; nothing is modified.
- **Common mistakes:** Misreading an old date-range filter as today's live total.

> **Developer Notes**
> - **Main screens:** `src/pages/dashboard/dashboard.tsx` (`/`), `src/pages/dashboard/fosdayenddetails.tsx` (`/salesExecutiveDayEnd`), `src/pages/Businessdetail/businessdetail.tsx` (`/businessdetail`).
> - **Data read/written:** Reads `DashboardData` (`totalSale`, `totalPurchase`, `toCollect`, `toPay`, `totalInvoice`, `totalCreditInvoice`, `outstandingCollected`, `outstandingPay`, `totalFSE`, `totalDSR`, `stockApproved`, `pendingStockReq`, `cashCollected`, `bankCollected`, `cashBalance`, `bankBalance`, `expenseAmt`, `graphData`) and FAQ/support modals (`BookMeetingModal`, `SendEmailModal`).
> - **Validations:** Date-range selection; YTD fiscal start boundary (`To be confirmed`).
> - **Affects:** Read-only consumer of Purchase, Sale, Stock, Receipt, and Expense data.

---

### 4.3 Profile, Bank/UPI, Plan Renewal, WhatsApp & Help

- **Purpose:** Stores firm identity, GST/license numbers, logos, bank/UPI details, invoice terms, CA details, subscription renewals, activity logs, and support FAQs.
- **Who uses it:** Distributor (`Admin permissions: To be confirmed`).
- **Steps:** Click top-right avatar → **Profile**; fill Firm Name, GSTIN, PAN, DLN, Food License, Udyam, TCS, E-Invoice/GST credentials, Logo, and Bank QR; configure Bank/UPI and Terms tabs; renew MANDIO or WhatsApp plans when needed.
- **What changes in the system:** Updates company master metadata printed on PDFs and unlocks the top-bar **E** (E-Invoice) button when credentials are saved.
- **Common mistakes:** Leaving E-Invoice credentials blank and wondering why the **E** button is missing from the navbar; letting the plan expire (which triggers `PlanExpiryModal`).

> **Developer Notes**
> - **Main screens:** `src/pages/profile/clientprofile.tsx` (`/ProfilePage`), `accountBankUpi.tsx`, `terms&condition.tsx`, `chartedaccount.tsx`, `changepassword.tsx`, `updatesettings.tsx`, `renewplan.tsx` (`/renewal`), `whatsappsubscription.tsx` (`/profile/whatsapp-subscription`), `dashboardactivity.tsx` (`/DashboardActivity`), `src/pages/HelpSupport/HelpSupport.tsx` (`/help-support`).
> - **Data read/written:** Reads/writes distributor profile via `useProfile()` hook, bank/UPI details, subscription payment status, and FAQ list.
> - **Validations:** `Navbar.tsx` checks `einvoice_username && einvoice_password` or `master_einvoice_id && master_einvoicepass` to render the `E` button; `usePlanExpiry` checks `status === "expired"`.
> - **Affects:** PDF Invoice/Receipt/Note headers & QR codes, E-Invoice access, and subscription lock state.

---

### 4.4 Loans & Liabilities

- **Purpose:** Lets business owners check eligibility, estimate interest, and apply for a credit line against mutual funds.
- **Who uses it:** Distributor.
- **Steps:** Click the Banknote icon in the navbar → adjust the amount slider (₹10,000–₹50,00,000) → click apply, enter Name, Mobile, Email, PAN, DOB, Purpose, and Consent → track status.
- **What changes in the system:** Submits a digital loan application to the lending partner integration; does not change stock, party balances, or cash/bank registers.
- **Common mistakes:** Entering a PAN or DOB that does not match official records.

> **Developer Notes**
> - **Main screens:** `src/pages/loans/LoansAndLiabilities.tsx` (`/loans-liabilities`), `src/pages/loans/LoanApplicationStatus.tsx` (`/loans-liabilities/status`).
> - **Data read/written:** Calls `fetchVoltDetails()` (`src/api/volt`) and `openVoltAccount()` (`src/services/volt.api`).
> - **Validations:** Minimum amount `₹10,000`, slider max `₹50,00,000`, PAN format, DOB validation, mandatory consent checkbox. Fixed display terms: `10.8% p.a.`, processing fee `₹1,500 + GST`.
> - **Affects:** Standalone module.

---

### 4.5 Master (FSE, Buyer/Seller, Beat, Discounts, Note Ledgers)

- **Purpose:** Central setup for Sales Executives, Retailers/Suppliers, Beats, Bulk Retailer Movement, Party Discounts, and Credit/Debit Note adjustment ledgers.
- **Who uses it:** Distributor (`Admin / FSE permissions: To be confirmed`).
- **Steps:** Create Beats → add FSEs → add Buyers/Sellers (or Bulk Upload) and assign Beats → optionally set Party Product Discounts → view/adjust notes in Credit Note Detail & Debit Note Detail.
- **What changes in the system:** Creates/updates master records and tracks adjusted vs pending amounts on Credit and Debit Notes.
- **Common mistakes:** Missing a customer's 15-digit GSTIN or State, which breaks GST tax splitting and E-Invoice/E-Way generation.

> **Developer Notes**
> - **Main screens:** `src/pages/master/saleexecutive.tsx` (`/master/customer`), `buyer_seller.tsx` (`/master/buyer_seller`), `beat.tsx` (`/master/beat`), `bulkretailer.tsx` (`/master/bulkretailer`), `RetailerBulkUpload.tsx` (`/master/retailer_bulk_upload`), `addpartyproductdiscount.tsx` (`/master/partyproductdiscount`), `main_credit_note_detail.tsx` (`/master/Creditnote`), `main_debit_note_detail.tsx` (`/master/debit-note`).
> - **Data read/written:** Calls `/master/fetch_all_fos`, `/master/fetch_user`, `/master/user_stock`, `/master/fos_serial_no`, `/master/update_status`, `/master/clear_credentials`, `/master/fetch_buyer_seller`, `master/add_buyer`, `master/update_buyer_status`, `master/delete_buyer_status`, `master/update_seller_status`, `master/delete_seller_status`, `master/seller_discount`, `get_state_list?country_name=India`.
> - **Validations:** Required party/beat fields; Note ledger displays `Pending Amt = Total Amt - Adjust Amt`.
> - **Affects:** Purchase, Stock Requests, Invoices, Receipts, Credit Notes, Debit Notes, DSR, and Reports.

---

### 4.6 Product Master, Add Payout & Waste/Damage Stock

- **Purpose:** Manages product catalog, categories, HSN/GST rates, unit conversion, supplier payouts, and damaged/expired stock write-offs.
- **Who uses it:** Distributor (`Admin permissions: To be confirmed`).
- **Steps:** Add Categories & Sub-categories → add Products with HSN, GST %, Purchase/Sale Price (or Bulk Upload) → record damaged items in **Waste/Damage Stock** or supplier payouts in **Add Payout**.
- **What changes in the system:** Product Master defines catalog items; Waste/Damage **reduces** warehouse stock; Add Payout records party payout bills.
- **Common mistakes:** Leaving HSN Code or GST % blank, or trying to mark more damaged quantity than available remaining stock.

> **Developer Notes**
> - **Main screens:** `src/pages/productmaster/product.tsx` (`/product/add`), `wastedamage.tsx` (`/product/waste_damage`), `addpayout.tsx` (`/add_payout`), `bulkuploaderpreview.tsx`, `bulkuploadtempdata.tsx`.
> - **Data read/written:** Calls `GET /product/getProductCategoryList`, `POST /product/getProductList`, `/product/addProductCategory`, `/product/updateProductCategoryData`, `/product/addProductSubCategory`, `/product/updateProductSubCategoryData`, `/product/updateProductSubCategoryStatus`, `/product/addConversionRate`, `GET /product/get_add_cart_damage`, `POST /product/save_add_cart_damage`.
> - **Validations:** Waste/Damage Qty cannot exceed `remainingStock` (`Max: ${remainingStock}`); IMEI selection required when available IMEIs exist. Add Payout requires `Party *`, `Invoice No *`, `Date *`, `Payout Type *`.
> - **Affects:** Purchase, Stock Transfer, Invoices, Returns, and `Damage Stock Register` report.

---

### 4.7 Purchase & Supplier Credit List

- **Purpose:** Records supplier bills to add inventory and tracks/settles unpaid supplier balances.
- **Who uses it:** Distributor (`Admin permissions: To be confirmed`).
- **Steps:** See [Workflow 3.1](#31-workflow-purchase-add-stock--credit-list).
- **What changes in the system:** **Increases** warehouse stock; reduces Cash/Bank if paid immediately, or **increases** supplier payable in Credit List if bought on credit.
- **Common mistakes:** Entering duplicate supplier bill numbers or forgetting Freight/Labour/TCS charges.

> **Developer Notes**
> - **Main screens:** `src/pages/purchase/addstock.tsx` (`/purchase/add_stock`), `PurchaseBulkUpload.tsx` (`/purchase/bulk_upload`), `creditlist.tsx` (`/purchase/credit_list`), `partypurchase.tsx` (`/purchase/partypurchase/:id`).
> - **Data read/written:** Calls `GET /purchase/getPurchasePartyList` and purchase submit/credit endpoints (`To be confirmed` exact submit path names in `addstock.tsx` beyond party list).
> - **Validations:** Requires Party, Bill No, Bill Date, items, and conditional payment fields (Cheque No/Date/Bank for Cheque, Txn No/Date/Bank for Online, Credit Days for Credit).
> - **Affects:** Product Stock, Cash/Bank, Supplier Credit List, Debit Note returnable pool, and Purchase Reports.

---

### 4.8 Debit Note & Purchase Return

- **Purpose:** Returns goods to suppliers or records value-only supplier adjustments.
- **Who uses it:** Distributor (`Admin permissions: To be confirmed`).
- **Steps:** See [Workflow 3.5](#35-workflow-debit-note-purchase-return).
- **What changes in the system:** **Reduces** warehouse stock (if Return Stock) and **reduces** supplier payable balance.
- **Common mistakes:** Trying to return more stock than is physically in Warehouse Closing Stock (causing "Out of Stock" even when original purchase qty was higher).

> **Developer Notes**
> - **Main screens:** `src/pages/purchase/generatedebitnote.tsx` (`/purchase/generate_debit_note`), `PurchaseReturn.tsx` (`/purchase/purchasereturn`).
> - **Data read/written:** Calls `GET /purchase/getPurchasePartyList`, `POST /purchase/getPurchaseStockReturnCartItemList`, debit note submit/delete endpoints. Backend: `purchase.service.ts` and `master.service.ts` (PDF).
> - **Validations:**
>   - `Net Amount = Total Amount + TCS - TDS`; must be `>= 0` (TDS cannot exceed `Total + TCS`).
>   - Return Stock qty cap: `Math.min(liveStock, partyReturnable)` in `getPurchaseStockReturnCartItemList`.
> - **Affects:** Warehouse Stock, `Debit Note Detail`, Supplier Ledger, and `E-Way Debit Note Invoices`.

---

### 4.9 Stock Requests & Executive Stock Transfers

- **Purpose:** Approves or cancels FSE stock requests and transfers stock between warehouse and FSEs.
- **Who uses it:** Distributor (approves/transfers); FSE (requests stock from field — `To be confirmed`).
- **Steps:** See [Workflow 3.2](#32-workflow-stock-transfer-to-fse).
- **What changes in the system:** **Reduces** Warehouse Closing Stock and **increases** FSE Stock; `Total Stock` stays unchanged.
- **Common mistakes:** Expecting stock held by an FSE to be available for warehouse-level Debit Note returns.

> **Developer Notes**
> - **Main screens:** `src/pages/stockmaster/pendingrequest.tsx` (`/pending_request`), `stocktransferred.tsx` (`/stock_transfer`), `cancelledrequest.tsx` (`/cancelled_request`), `fsestocktransfer.tsx` (`/Executive_stocktransfer`).
> - **Data read/written:** Calls `GET /stock_request/pending_stock`, `POST /master/fetch_all_fos`, and transfer/approve/cancel endpoints.
> - **Validations:** IMEI selection and approved qty bounds against available stock.
> - **Affects:** Warehouse Closing Stock, FSE Stock, `Stock DSR`, and `Sale Executive` stock view.

---

### 4.10 Generate Invoice, Quotations & All Invoices

- **Purpose:** Creates customer invoices and quotations, supports Excel bulk upload, and lets you search, edit, backdate, or print all past bills.
- **Who uses it:** Distributor (`Admin / FSE web access: To be confirmed`).
- **Steps:** See [Workflow 3.3](#33-workflow-invoice--receipt).
- **What changes in the system:** Final Invoice **reduces** stock and **increases** customer receivable (unless paid immediately). Quotations do **not** touch stock.
- **Common mistakes:** Picking the wrong Tax Preference (Inclusive vs Exclusive) or editing an invoice after E-Invoice/E-Way generation.

> **Developer Notes**
> - **Main screens:** `src/pages/sale/invoice-generation/generateInvoice.tsx` (`/generate-invoice`), `addnewquotation.tsx` (`/AddNewQuotation`), `convertquotation.tsx` (`/ConvertQuotation/:id`), `SaleBulkUpload.tsx` (`/sale/bulk_upload`), `UploaderFileSummary.tsx` (`/uploader-file-summary`), `src/pages/sale/Invoices/allinvoice.tsx` (`/invoice`).
> - **Data read/written:** Calls `GET /sale/fetchRetailerparty`, `POST /quotations`, `POST /quotations/${id}/cancel`, and invoice list/create/edit endpoints.
> - **Validations:** Party, Invoice Date, Invoice Type, Tax Preference (`Inclusive` / `Exclusive`), and stock availability.
> - **Affects:** Stock, `All Invoices`, `Generate Receipt`, `Sales Return`, `E-Way Bill`, `E-Invoice`, `DSR`, and `Sale Reports`.

---

### 4.11 Sales Return & Credit Note

- **Purpose:** Processes customer goods returns or value-only Credit Notes.
- **Who uses it:** Distributor (`Admin / FSE permissions: To be confirmed`).
- **Steps:** See [Workflow 3.4](#34-workflow-credit-note-sales-return).
- **What changes in the system:** **Increases** warehouse stock (if Return Stock) and gives the customer a credit balance.
- **Common mistakes:** Entering TDS greater than `Total + TCS` (blocked by validation).

> **Developer Notes**
> - **Main screens:** `src/pages/sale/salereturn/Salesreturn.tsx` (`/sale_return`).
> - **Data read/written:** Calls `GET /sale/fetchRetailerparty`, `POST /sale/getSaleReturnItems`, and Direct/Return Credit Note create/delete endpoints (`/sale/createDirectCreditNote`, etc.). Backend: `sale.service.ts` and `master.service.ts` (PDF).
> - **Validations:** `Net Amount = Total Amount + TCS - TDS` and cannot be negative; `partyId` required unless cash/walk-in party handling applies (earlier fix addressed missing `partyId` on cash party).
> - **Affects:** Warehouse Stock, `Credit Note Detail`, Customer Ledger, and `Sale Return Register`.

---

### 4.12 Generate Receipt & Receipt Book

- **Purpose:** Records customer payments (Cash/Cheque/Online) against pending bills or as advance, and provides a searchable Receipt Book.
- **Who uses it:** Distributor (`Admin / FSE permissions: To be confirmed`).
- **Steps:** See [Workflow 3.3](#33-workflow-invoice--receipt).
- **What changes in the system:** **Reduces** customer pending balance and **increases** Cash In Hand or Cash At Bank.
- **Common mistakes:** Forgetting to choose the Deposit Bank for Cheque/Online receipts.

> **Developer Notes**
> - **Main screens:** `src/pages/sale/receipt-generation.tsx` (`/generate-receipt`), `src/pages/sale/receiptbook/receiptBook.tsx` (`/receipt-book`).
> - **Data read/written:** Calls `GET /sale/fetchRetailerparty`, `GET /sale/getmoneyreceiptproduct`, `GET /purchase/getDistributorBankDetails`, `GET /sale/getReceiptTabs`, `POST /sale/money-receipt-submit`.
> - **Validations:** Positive receipt amount, valid payment mode, Cheque/Txn No & Deposit Bank for non-cash payments.
> - **Affects:** `All Invoices` pending amounts, `Cash In Hand` / `Cash At Bank`, `Collection DSR`, and `Receipt Registers`.

---

### 4.13 Multi Recharge & Payout Invoice

- **Purpose:** **Multi Recharge** manages telecom/operator recharge sales and target summaries; **Payout Invoice** tracks monthly commission bills with GST.
- **Who uses it:** Distributor (`Admin permissions: To be confirmed`).
- **Steps:** For Multi Recharge, select Party, Operator, Payment Mode, Bank, Retailer, and Amount/Qty; manage operators in `/operator` and targets in `/multi_recharge_target_summary`. For Payout Invoice, filter by Party, Month, and Year to review accepted commission bills.
- **What changes in the system:** Records recharge sales/balances and commission invoice totals (`Commission + CGST + SGST + IGST`).
- **Common mistakes:** Selecting the wrong Operator or Month/Year filter.

> **Developer Notes**
> - **Main screens:** `src/pages/sale/multirecharge/Multirecharge.tsx` (`/multi_recharge`), `operator.tsx` (`/operator`), `targetsummary.tsx` (`/multi_recharge_target_summary`), `src/pages/sale/payout-invoice/Payout.tsx` (`/payout_invoice`).
> - **Data read/written:** Reads/writes operator recharge transactions and monthly payout invoice records (`To be confirmed` exact endpoint names).
> - **Validations:** Valid party/operator/bank selection and non-negative amounts.
> - **Affects:** Sales & Commission reporting.

---

### 4.14 E-Way Bill & E-Invoice

- **Purpose:** Generates GST transport permits (**E-Way Bill**) and government-signed B2B invoice IRNs/QR codes (**E-Invoice**).
- **Who uses it:** Distributor (`Admin permissions: To be confirmed`).
- **Steps:** See [Workflow 3.6](#36-workflow-e-way-bill) and [Workflow 3.7](#37-workflow-e-invoice).
- **What changes in the system:** Attaches E-Way Bill numbers or IRN/QR codes to existing Invoices/Debit Notes; does not change stock or cash.
- **Common mistakes:** Missing Pincode, invalid GSTIN, missing HSN Code, or missing E-Invoice credentials in Profile.

> **Developer Notes**
> - **Main screens:**
>   - E-Way: `EWayInvoices.tsx` (`/ewaybill`), `EWayDebitNoteInvoices.tsx` (`/eway-debit-note-invoices`), `EwayBillGeneration.tsx` (`/ewaybillGeneration/:txn`), `EWayHistory.tsx` (`/eway-history`), `EwayErrorList.tsx` (`/eway-error-list`), `EWayProfile.tsx` (`/eway-profile`).
>   - E-Invoice: `EInvoiceGeneration.tsx` (`/e-invoice`), `EinvoiceBillGeneration.tsx` (`/einvoiceGeneration/:txn`), `EinvoiceUpload.tsx` (`/einvoice-upload`), `EinvoiceHistory.tsx` (`/einvoice-history`), `EinvoiceErrorList.tsx` (`/einvoice-error-list`), `EinvoiceProfile.tsx` (`/einvoice-profile`).
> - **Data read/written:** E-Way calls `GET /sale/getEwayDocumentType`, `PUT /sale/ewayBillGenerate`. E-Invoice calls `POST /sale/getEinvoiceBills`, `POST /sale/generateEinvoice`, `POST /sale/toggleEinvoiceHold`, `PUT /sale/updateBillMoveToBackDate`, `POST /sale/getEinvoiceHistory`.
> - **Validations:** Alphanumeric/numeric checks on transport/pincode fields; `EwayInvoices` & `EInvoiceGeneration` block setting `bill_date` after today; E-Invoice `E` navbar button requires saved credentials in Profile.
> - **Affects:** GST compliance status on Sales Invoices and Debit Notes.

---

### 4.15 DSR (Collection DSR & Stock DSR)

- **Purpose:** Daily closing controls (**Day Open / Day Close**) plus daily tables of FSE collections and stock movement.
- **Who uses it:** Distributor (`Admin / FSE permissions: To be confirmed`).
- **Steps:** See [Workflow 3.8](#38-workflow-day-close-dsr--fse-day-end).
- **What changes in the system:** Opening or closing the day locks/unlocks daily DSR status for today's date.
- **Common mistakes:** Looking for Day Open/Close buttons on a past date—they only appear for **today's date**.

> **Developer Notes**
> - **Main screens:** `src/pages/DSR/CollectionDsr.tsx` (`/collection_dsr`), `src/pages/DSR/stockdsr.tsx` (`/stockdsr`).
> - **Data read/written:** Calls `POST /stock_dsr/getCollectionDsr`, `POST /stock_dsr/day_open_dsr`, `POST /stock_dsr/day_end_dsr`, and Stock DSR fetch endpoint.
> - **Validations:** Confirmation dialog (`useConfirm`) before Day Open / Day Close; action buttons gated to `selectedDate === todayDate`.
> - **Affects:** Daily operational closing state and Excel/PDF DSR exports.

---

### 4.16 Report Hub 360 & Cash/Bank/Expense

- **Purpose:** Central hub of 45+ operational, financial, GST, stock, party, and cash/bank/expense reports.
- **Who uses it:** Distributor (`Admin permissions: To be confirmed`).
- **Steps:** Open `/reports`, type a report name in the search box, open the report, set date/party filters, and export Excel or PDF.
- **What changes in the system:** Reports are read-only; **Cash/Bank Deposit**, **Add Bank Money**, and **Expense Master** record cash/bank movements and expenses.
- **Common mistakes:** Mixing up Cash In Hand and Cash At Bank when recording bank deposits or expenses.

> **Developer Notes**
> - **Main screens:** `src/pages/reports/Reports.tsx` (`/reports`) plus 7 active categories:
>   - *Sale:* `SalesRegister`, `SalesCancelEdit`, `SalesReceiptCancelRegister`, `SaleReturnRegister`, `SalesReceiptRegister`, `MoneyReceiptRegister`, `SaleExecutiveRegister`, `AdvancePaymentDetail`, `ChequeBillDetail`.
>   - *Stocks:* `DtrTxn`, `DistributoeStoch` (+ `MonthlyStockReport`), `Stocktransfer`, `StockSummary`, `StockDetails`, `AllSales`, `Autofil`, `DtrAutofil`.
>   - *Retailer:* `RetailerTDS`, `RetailerCredit`, `CreditNoteDetailRetailer`, `RetailerLedger`, `RetailerMonthly`, `ItemsSale`, `RetailerSales`, `RetailerReturnable`, `FreeScema`.
>   - *Purchase:* `Purchase`, `PurchaseCancelRegister`, `CreditSummary`, `PurchaseReceiptRegister`, `PurchaseLedgerSummary`, `PurchaseTDSRegister`, `PurchaseAdvancePayemnt`.
>   - *Miscellaneous:* `DamageStock`, `ReceiptPayment`, `BulkUpload`, `SerialanoReturn`, `ProductSerial`, `GstinNumberBills`.
>   - *Cash / Bank:* `CashInhand`, `CashFlowReport`, `CashAtBank`, `AddBankMoneyAction`, `BankFlowReport`, `BankDeposit`, `ExpenseMaster`, `ExpenseHeadMaster`.
>   - *Financial Year:* `SaleRegisterFinancialYear`, `PurchaseFinancialYear`, `MoneyReport`, `ChallanReport`.
> - **Data read/written:** Report queries and Cash/Bank/Expense CRUD endpoints (`To be confirmed` individual report endpoint list).
> - **Validations:** Date range and party/filter validation per report.
> - **Affects:** Financial and audit reporting across the entire system.

---

### 4.17 E-Commerce Mode

- **Purpose:** Alternate streamlined dashboard layout automatically shown when `ecommerceEnabled === true` on the user's account.
- **Who uses it:** Distributor with E-Commerce mode enabled.
- **Steps:** Log in normally; `Layout.tsx` loads `EcommSidebar` and `EcommNavbar` with dedicated routes for Master, Purchase, Product, Sale, E-Way, Bank/Expense, and E-Commerce Reports.
- **What changes in the system:** Same business concepts (Stock, Party Balance, Cash/Bank), using E-Commerce-specific screens.
- **Common mistakes:** Detailed per-screen E-Commerce formulas and field differences are `To be confirmed` (note: `GenerateCreditNoteEcomm.tsx` has a known `TDS` label on a `TCS` input).

> **Developer Notes**
> - **Main screens:** `src/pages/ecommerce/homepage.tsx` (`/ecomm-home`), `BuyerSeller.tsx` (`/ecombuyerseller`), `AddStockEcomm`, `EcommCreditList`, `GenerateDebitEcomm`, `ProductMasterEcomm`, `InvoiceBook`, `GenerateInvoiceEcomm`, `GenerateReceiptEcomm`, `GenerateCreditNoteEcomm`, `PurchaseOrderSheet`, `InventoryMaster`, `BankStatement`, `BankManagement`, `ExpenseManagement`, `ReportsMenu`, etc.
> - **Data read/written:** Controlled by `auth.ecommerceEnabled` in Redux.
> - **Validations:** Per-screen E-Commerce validations (`To be confirmed`).
> - **Affects:** Replaces standard sidebar/navbar routes when enabled.

---

## 5. Worked Calculation Examples

### 1. Credit Note & Debit Note Net Amount
**Formula:** `Net Amount = Total Amount + TCS - TDS` *(cannot be `< 0`)*
- **Example:** Total Amount = `₹1,000`, TCS = `₹100`, TDS = `₹10`
- **Calculation:** `1,000 + 100 - 10 = ₹1,090`
- **Invalid Case:** If Total = `₹1,000`, TCS = `₹0`, TDS = `₹1,200` → `1,000 - 1,200 = -200` → **Blocked by validation** (`Net Amount` cannot be negative).

### 2. Debit Note Returnable Stock Quantity
**Formula:** `Max Returnable Qty = min(Warehouse Closing Stock, Party Returnable Qty)`
- **Example:** You originally bought **50 units** from Supplier A (`Party Returnable = 50`). Later you sold **35 units**, transferred **2 units** to an FSE, and marked **5 units** damaged. Your Warehouse Closing Stock is **8 units** (`Total Stock = 8 + 2 = 10`).
- **Calculation:** `min(8, 50) = 8 units`. You can return at most **8 units** to Supplier A right now.

### 3. Purchase Net Amount & Credit List Balance
**Formula:** `Net Amount = Items Total + Labour + Freight + Other Expenses + TCS`
- **Example:** Items = `₹10,000`, Labour = `₹200`, Freight = `₹500`, TCS = `₹100`
- **Calculation:** `Net Amount = 10,000 + 200 + 500 + 100 = ₹10,800`
- If you pay `₹4,000` upfront, **Pending Amt** in Credit List = `10,800 - 4,000 = ₹6,800`.

### 4. Sales Invoice: Tax Exclusive vs Inclusive (18% GST)
- **Exclusive Example:** Item Price = `₹1,000`, GST 18% = `₹180` → **Final Bill = ₹1,180**.
- **Inclusive Example:** Item Price = `₹1,180` (18% GST included) → Base Value = `1,180 / 1.18 = ₹1,000`, GST = `₹180` → **Final Bill = ₹1,180**.

### 5. Receipt Settlement & Credit Note Adjustment
- **Example:** Customer owes `₹10,000` on Invoice #105. They pay `₹6,000` via UPI and adjust a `₹1,000` Credit Note.
- **Calculation:** Remaining Due = `10,000 - 6,000 - 1,000 = ₹3,000`.
- Credit Note Pending Balance (if Note was `₹2,000`): `2,000 - 1,000 = ₹1,000`.

### 6. Total Stock & Daily Closing Stock
**Formula:** `Closing Stock = Opening + Add/Purchase + FSE Return - Sale - Transfer - Debit Note - Damage`  
**Total Stock:** `Warehouse Closing Stock + FSE Stock`
- **Example:** Opening `0` + Purchase `100` + FSE Return `3` − Transfer `5` − Debit Note `50` − Damage `40` = **Warehouse Closing Stock `8`**.
- If FSE holds `2` units (`5 transferred - 3 returned`), **Total Stock = `8 + 2 = 10`**.

### 7. Waste / Damage Stock Value
**Formula:** `Damage Total = Damaged Qty × Product Price`
- **Example:** `5` damaged units at `₹200` each = `₹1,000` total loss; Warehouse Closing Stock drops by `5`.

---

## 6. Glossary

| Term | Meaning |
| :--- | :--- |
| **Beat** | A route or cluster of retail shops assigned to an FSE. |
| **CGST / SGST / IGST** | GST split: CGST+SGST for same-state trade; IGST for interstate trade. |
| **Credit Note** | Document reducing what a customer owes (goods returned or price adjusted). |
| **Debit Note** | Document reducing what you owe a supplier (goods returned or price adjusted). |
| **DSR** | Daily Sales Report (`Collection DSR` and `Stock DSR`) with Day Open / Day Close. |
| **E-Invoice (IRN)** | GST-portal-verified B2B invoice with unique Invoice Reference Number and QR code. |
| **E-Way Bill** | Electronic transport permit required for moving goods above the GST threshold. |
| **FSE / FOS** | Field Sales Executive / Field Operations Staff selling in the market. |
| **HSN Code** | Standard government product classification code for GST. |
| **IMEI / Serial No** | Unique piece-level identifier for serialized items. |
| **Inclusive / Exclusive** | Whether GST is already inside the item price (Inclusive) or added on top (Exclusive). |
| **TCS / TDS** | TCS is tax **added** to bill total; TDS is tax **subtracted** from bill total. |

---

## 7. FAQ (15 Common Questions)

1. **Why does Debit Note say "Out of Stock" when I bought 50 units from that supplier?**  
   Because returnable qty is `min(Warehouse Closing Stock, Party Returnable Qty)`. If only 8 units remain in your warehouse (after sales, FSE transfers, or damage), you can only return up to 8.
2. **Does FSE Stock count toward Warehouse Closing Stock for Debit Notes?**  
   No. FSE Stock is separate (`Total Stock = Warehouse Closing Stock + FSE Stock`). Bring unused stock back from the FSE first if you want to return it to a supplier.
3. **What is the difference between Return Stock and Direct Credit/Debit Note?**  
   *Return Stock* moves physical items back into/out of inventory; *Direct* adjusts only money without touching stock.
4. **Why can't I enter a large TDS on a Credit Note or Debit Note?**  
   Because `Net Amount = Total + TCS - TDS` is validated so it can never be negative.
5. **Does creating a Quotation reduce my stock?**  
   No. Stock only changes when you convert the Quotation into a final Invoice.
6. **Why is the "E" (E-Invoice) button missing from my top bar?**  
   The `E` button only appears after you save valid E-Invoice credentials in **Profile**.
7. **Why do Day Open / Day Close buttons disappear when I pick yesterday's date in DSR?**  
   Day Open and Day Close controls are only shown for **today's date**.
8. **How do I pay a supplier I bought from on Credit?**  
   Go to **Purchase → Credit List**, find the supplier/bill, and click Action to record payment.
9. **Where do I see how much of a Customer's Credit Note is still unused?**  
   Open **Master → Credit Note Detail** (`Pending Amt = Total Amt - Adjust Amt`).
10. **What happens if my MANDIO plan expires?**  
    A `PlanExpiryModal` appears and blocks actions until you click **Pay Now** and complete renewal on `/renewal`.
11. **Why did my E-Way Bill fail to generate?**  
    Usually due to a missing/invalid Party GSTIN, missing Pincode, missing product HSN Code, or missing E-Way credentials in **E-Way Profile**.
12. **Can I bulk-upload Products, Retailers, Purchases, or Sales?**  
    Yes—MANDIO supports bulk uploaders in **Product Master**, **Master → Retailer Bulk Upload**, **Purchase Bulk Upload**, **Sale Bulk Upload**, and **E-Invoice Upload**.
13. **What is the difference between Collection DSR and Stock DSR?**  
    *Collection DSR* tracks FSE collections and payment/tax transactions; *Stock DSR* tracks product-wise daily stock movement.
14. **Why does my sidebar look different from someone else's MANDIO account?**  
    Accounts with **E-Commerce Mode** enabled (`ecommerceEnabled === true`) automatically load the E-Commerce sidebar and routes.
15. **Where do I record damaged or expired stock without making a sale or return?**  
    Use **Product → Waste/Damage Stock**; it deducts the damaged qty/IMEIs from warehouse stock and logs them in the **Damage Stock Register**.

---

## 8. Unclear / To Be Confirmed Items

The following details could not be fully confirmed from the inspected web dashboard code alone:

1. **Admin vs Distributor vs FSE Role Restrictions:** The web dashboard (`ProtectedRoute.tsx` and `app-sidebar.tsx`) does not lock screens by `user_role`. Exact Admin-only backend controls and FSE mobile app screens are **To be confirmed**.
2. **YTD Start Date in Business Detail:** Whether YTD begins on April 1 (Indian Financial Year) or January 1 (Calendar Year) is **To be confirmed**.
3. **Exact Cess & Rounding Rules:** Item-level Cess calculation and decimal rounding rules across every sub-screen are **To be confirmed**.
4. **Exact Endpoint Names for Some Screens:** Individual submit/list endpoint URLs in `addstock.tsx` (submit), `Multirecharge.tsx`, `Payout.tsx`, and individual Report sub-pages were not all extracted and are **To be confirmed**.
5. **E-Commerce Mode Sub-Screens:** Field-by-field labels and calculations inside every individual E-Commerce page (such as `PurchaseOrderSheet`, `TradingAccountEcomm`, and `GenerateCreditNoteEcomm` tax labels) are **To be confirmed**.
