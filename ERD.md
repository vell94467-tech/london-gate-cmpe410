# Coursework ERD

This diagram shows the coursework model scope. The existing accounting ledger and legacy travel tables also support the workspace.

```mermaid
erDiagram
    USERS |o..o{ VISA_REQUESTS : "follows up (application link)"
    ACCT_PARTIES |o--o{ ACCT_DOCUMENTS : "is named on"
    ACCT_DOCUMENTS ||--o{ ACCT_DOCUMENT_LINES : contains
    ACCT_ITEMS |o--o{ ACCT_DOCUMENT_LINES : "is referenced by"

    USERS {
        int id PK
        string username UK
        string role
        string accounting_role
    }
    VISA_REQUESTS {
        int id PK
        string reference_number
        string follow_up_status
        int followed_up_by "nullable application link to users.id"
    }
    ACCT_PARTIES {
        bigint id PK
        string kind
        string name
    }
    ACCT_DOCUMENTS {
        bigint id PK
        string number UK
        bigint party_id FK
        string kind
        string currency
    }
    ACCT_DOCUMENT_LINES {
        bigint id PK
        bigint document_id FK
        bigint item_id FK
        string description
        int quantity
        bigint unit_price
    }
    ACCT_ITEMS {
        bigint id PK
        string sku UK
        string kind
        string currency
    }
    HOMEPAGE_BANNERS {
        bigint id PK
        string name
        int sort_order
        boolean is_active
    }
    WEBSITE_CONTENT {
        int id PK
        json content
    }
    WEBSITE_ASSETS {
        bigint id PK
        string path
    }
```

- `User::followedUpInquiries()` and `VisaInquiry::followedUpBy()` represent the one-to-many relationship.
- `AccountingDocument::items()` and `AccountingItem::documents()` represent the many-to-many relationship through `acct_document_lines`. Each line keeps its own quantity and price, and free-text lines may have no item.
- Website content refers to published asset URLs inside JSON. The schema has no relational constraint between the content and asset tables.
