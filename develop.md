Ceddy AI
ceddyai.com
SaaS Development Plan
Laravel 12 + React (built-in)  |  OpenAI API
Project Overview
Three-phase delivery plan for a multi-tenant SaaS chatbot platform.

Phase	Focus	Scope
Phase 1	Database Development	Schema design, migrations, models, seeders
Phase 2	Frontend + Backend Integration	All pages, auth, chatbot engine, script delivery
Phase 3	Subscription & Billing	LemonSqueezy integration, plans, webhooks

Technology Stack
•Backend:  Laravel 12
•Frontend:  React (Laravel built-in integration)
•AI Engine:  OpenAI API
•Billing:  LemonSqueezy
•Authentication:  Email + OTP verification

User Roles
Role	Access Level	Capabilities
Admin	Full access	Manage users, all chatbots, global settings
User	Self-service	Create & manage own chatbots, copy embed script

PHASE 1  —  Database Development  
Core SaaS Functionality
The central feature is an embeddable AI chatbot. Once a user creates a chatbot, the system automatically generates a JavaScript embed script. The user copies this script and pastes it into their website's index page — the chatbot then appears in the bottom-right corner of every page.

How the Embed Works
•User fills in chatbot details (name, FAQ, company data, tone, etc.)
•System creates the chatbot and provisions it via the OpenAI API
•A unique <script> tag is generated and displayed to the user
•User pastes the script into their site's <head> or before </body>
•The chatbot widget renders bottom-right on the user's website

Authentication Pages
Registration
•Email input + email OTP verification flow
•User provides name, email, password
•OTP sent to email; user enters code to activate account

Login
•Email + password authentication
•Redirect to role-appropriate dashboard on success

Admin Portal
Full-access portal for managing the entire platform.

Dashboard
•Platform-wide statistics (total users, chatbots, usage metrics)

Users
•List, search, and view all registered users
•Activate, deactivate, or delete accounts

Chatbots
•View all chatbots across every company / user account
•Create a new chatbot on behalf of any user
•Edit chatbot settings (FAQ, company data, tone, etc.)
•Enable or disable any chatbot globally

Account
•Change administrator password

User Portal
Self-service portal for registered users to create and manage their own chatbots.

Dashboard
•Overview of the user's own chatbots and usage statistics

My Chatbots
•Create a new chatbot
•Provide chatbot details:
◦FAQ entries
◦Company information and context
◦Preferred tone / persona
•After creation, view and copy the generated embed script
•Edit existing chatbot settings
•Enable or disable chatbots

Account
•Change password

PHASE 2  —  Frontend Development & Backend Integration  
Development Scope
Build and connect all pages defined in Phase 1. This phase bridges the database layer with the user-facing interface.

Frontend Build
•Implement all Admin and User portal pages using React
•Responsive design for desktop and mobile
•Consistent UI component library and design system

Backend Integration
•Wire all React pages to Laravel API endpoints
•Integrate OpenAI API for chatbot inference and context handling
•Implement embed script generation and delivery
•Session management, role-based access control (RBAC)
•OTP email flow integration

PHASE 3  —  Subscription & Billing  
LemonSqueezy Integration
Monetise the platform with a subscription layer powered by LemonSqueezy.

Subscription Features
•Define subscription plans (e.g., Free, Starter, Pro)
•Enforce plan-based limits on chatbot count and usage
•Checkout flow via LemonSqueezy hosted pages
•Webhook handling for subscription lifecycle events
•Upgrade, downgrade, and cancellation flows
•Billing history and invoice access in User Account page
