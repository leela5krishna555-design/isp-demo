# NovaFiber ISP — Broadband Management System & Android App

A full-stack Broadband ISP Customer Onboarding, Billing, PPPoE Management, and Support Portal built with **PHP, MySQL, HTML/CSS**, and packaged as a native **Android APK**.

## Live Links
- **Live Web Portal:** <https://novafiber-isp.lovestoblog.com>
- **Android App (.apk) Direct Download:** <https://github.com/leela5krishna555-design/isp-demo/raw/main/app-release.apk>
## Demo Login Credentials

| Role | Mobile Number | Password | Key Capabilities |
| :--- | :--- | :--- | :--- |
| **Admin** | `9999999999` | `admin123` | Approve new connection enquiries, activate/suspend PPPoE subscribers, trace NAT/SNAT IP logs |
| **Staff / Technician** | `8888888888` | `staff123` | Resolve customer support complaints, log offline cash renewals |
| **Customer** | `7777777777` | `cust123` | View active plan & expiry date, renew subscription, view receipts, raise support tickets |

## Core Features
- **Public Enquiry Portal:** New customers can select their local zone and broadband plan to submit installation requests directly into MySQL.
- **One-Click PPPoE Provisioning:** Admins convert enquiries into active PPPoE accounts with automated username generation and 30-day validity.
- **Billing & Field Collection:** Supports both online customer renewals and offline technician cash collection logging.
- **Compliance Log Tracer:** Searchable NAT/SNAT IP and port mapping log lookup for subscriber verification.
