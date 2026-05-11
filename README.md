# LeadFlow CRM Pro

A premium WordPress CRM and lead tracking plugin with advanced lead attribution, UTM tracking, analytics dashboard, form management, campaign insights, and conversion tracking.

---

# Features

## Lead Capture & Form Builder

- Create unlimited forms
- Multiple form types:
  - Lead Form
  - Newsletter Form
  - Subscription Form
  - Contact Form
  - Booking Form
  - Quote Request Form
  - Event Registration Form
  - Custom Forms
- AJAX-powered form submission
- Shortcode support
- Responsive frontend forms

---

# Lead Attribution Tracking

LeadFlow CRM automatically tracks:

- `utm_source`
- `utm_medium`
- `utm_campaign`
- `utm_term`
- `utm_content`

Additional tracking:

- Landing page
- Referrer URL
- Device type
- Browser
- Operating system
- Session ID

Supported traffic sources:

- Facebook
- Instagram
- Google
- YouTube
- TikTok
- LinkedIn
- Direct traffic
- Referral traffic

---

# CRM Dashboard

Modern analytics dashboard with:

- KPI overview cards
- Lead conversion analytics
- Leads by source
- Leads by campaign
- Leads by form type
- Lead status analytics
- Recent leads
- Daily lead trends
- Conversion rate tracking

Built using:

- Chart.js
- WordPress Admin UI
- Responsive SaaS-inspired design

---

# Lead Management

- Search leads instantly
- AJAX filtering
- Status management
- Lead detail pages
- Internal notes
- Activity timeline
- Lead source tracking
- Campaign attribution

Lead statuses:

- New
- Contacted
- Qualified
- Proposal Sent
- Won
- Lost
- Spam

---

# Email Notifications

Supports:

- Admin email notifications
- Lead confirmation emails
- Custom email templates
- Placeholder support

Example placeholders:

```text
{name}
{email}
{phone}
{message}
```

SMTP recommended for production.

Compatible with:

- FluentSMTP
- WP Mail SMTP
- Post SMTP

---

# CSV Export

Export all leads with:

- Contact details
- UTM data
- Campaign data
- Device information
- Lead statuses
- Attribution details

---

# Tech Stack

- PHP OOP
- WordPress Plugin API
- AJAX
- Chart.js
- MySQL Custom Tables
- Vanilla JavaScript

---

# Plugin Structure

```text
leadflow-crm-pro/
├── leadflow-crm-pro.php
├── includes/
├── public/
├── assets/
├── admin/
└── README.md
```

---

# Installation

## Manual Installation

1. Download the plugin ZIP
2. Upload to:

```text
wp-content/plugins/
```

3. Activate the plugin in WordPress
4. Go to:

```text
LeadFlow CRM
```

---

# Development Setup

Recommended environment:

- WordPress 6+
- PHP 8+
- MySQL 5.7+
- LocalWP / XAMPP / Laragon

---

# Example UTM URL

```text
https://yourwebsite.com/landing-page/?utm_source=facebook&utm_medium=cpc&utm_campaign=summer_sale
```

---

# Dashboard Preview

Features included:

- Leads Overview Graph
- Source Analytics
- Campaign Analytics
- Form Type Analytics
- Recent Leads Table
- Lead Status Charts

---

# Roadmap

## Upcoming Features

- Drag-and-drop form builder
- Webhooks
- Zapier integration
- Google Sheets integration
- Meta Pixel integration
- Google Analytics integration
- Kanban pipeline
- Team roles & permissions
- Lead scoring
- AI lead insights
- Automation workflows
- REST API
- SaaS cloud sync
- White label mode

---

# Security

LeadFlow CRM follows WordPress security best practices:

- Nonces
- Sanitization
- Escaping
- Prepared SQL queries
- Capability checks
- Secure AJAX endpoints

---

# License

GPL v2 or later

---

# Author

Developed by Anthony Mark Lopez

---

# Support

For issues, feature requests, or contributions:

- Open a GitHub issue
- Submit a pull request

---

# Screenshots

## Dashboard

Modern analytics dashboard with graphs and lead insights.

## Lead Management

Manage leads, statuses, notes, and attribution data.

## Form Builder

Create and manage lead forms with shortcode support.

---

# Contributing

Contributions are welcome.

1. Fork the repository
2. Create a feature branch
3. Commit changes
4. Submit a pull request

---

# Changelog

## v1.0.0

Initial MVP release

### Features

- Lead forms
- UTM tracking
- CRM dashboard
- Analytics
- AJAX filtering
- CSV export
- Email notifications
- Notes & activity timeline
- Form type system
