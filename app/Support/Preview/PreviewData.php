<?php

namespace App\Support\Preview;

class PreviewData
{
    public static function shared(string $role = 'user'): array
    {
        return [
            'role' => $role,
            'roles' => ['user', 'admin'],
        ];
    }

    public static function userDashboard(): array
    {
        return [
            'stats' => [
                ['label' => 'Total Chatbots', 'value' => '4', 'hint' => 'Unlimited bots on one account'],
                ['label' => 'Active Chatbots', 'value' => '3', 'hint' => 'One draft bot still in setup'],
                ['label' => 'Monthly Conversations', 'value' => '1,284', 'hint' => 'Across all active widgets'],
            ],
            'recentChatbots' => self::userChatbots(),
        ];
    }

    public static function userChatbots(): array
    {
        return [
            [
                'id' => 'support-bot',
                'name' => 'Support Bot',
                'domain' => 'ceddyai.com',
                'status' => 'active',
                'faq_count' => 12,
                'updated_at' => '2 hours ago',
            ],
            [
                'id' => 'sales-bot',
                'name' => 'Sales Bot',
                'domain' => 'pricing.ceddyai.com',
                'status' => 'draft',
                'faq_count' => 7,
                'updated_at' => 'Yesterday',
            ],
            [
                'id' => 'onboarding-bot',
                'name' => 'Onboarding Bot',
                'domain' => 'app.ceddyai.com',
                'status' => 'active',
                'faq_count' => 9,
                'updated_at' => '3 days ago',
            ],
        ];
    }

    public static function chatbotForm(): array
    {
        return [
            'name' => 'Support Bot',
            'domain' => 'ceddyai.com',
            'welcome_message' => 'Hi there, how can I help today?',
            'fallback_message' => 'I do not have that answer yet, but I can point you to support.',
            'tone' => 'Friendly and concise',
            'instructions' => 'Answer using the provided FAQs and company context only.',
            'company_context' => 'Ceddy AI helps businesses launch domain-specific AI assistants.',
            'faqs' => [
                ['question' => 'What does Ceddy AI do?', 'answer' => 'We build embeddable AI chatbots for websites.'],
                ['question' => 'Can I use my own domain?', 'answer' => 'Yes, each chatbot is tied to a specific domain.'],
            ],
        ];
    }

    public static function chatbotDetail(string $chatbot): array
    {
        return [
            'id' => $chatbot,
            'name' => str($chatbot)->replace('-', ' ')->title()->toString(),
            'domain' => $chatbot === 'sales-bot' ? 'pricing.ceddyai.com' : 'ceddyai.com',
            'status' => $chatbot === 'sales-bot' ? 'draft' : 'active',
            'embed_script' => "<script src=\"https://cdn.ceddyai.test/widget.js\" data-chatbot=\"{$chatbot}\"></script>",
            'welcome_message' => 'Hi there, how can I help today?',
            'tone' => 'Friendly and concise',
            'faq_count' => 12,
            'updated_at' => '2 hours ago',
        ] + self::chatbotForm();
    }

    public static function usageSummary(): array
    {
        return [
            'totals' => [
                ['label' => 'Conversations', 'value' => '1,284'],
                ['label' => 'Messages', 'value' => '8,912'],
                ['label' => 'Estimated Cost', 'value' => '$84.20'],
            ],
            'days' => [
                ['day' => 'Mon', 'conversations' => 142],
                ['day' => 'Tue', 'conversations' => 188],
                ['day' => 'Wed', 'conversations' => 176],
                ['day' => 'Thu', 'conversations' => 205],
                ['day' => 'Fri', 'conversations' => 221],
            ],
        ];
    }

    public static function billing(): array
    {
        return [
            'current_plan' => [
                'name' => 'Pro',
                'price' => '$49 / month',
                'status' => 'Active',
            ],
            'plans' => [
                ['name' => 'Free', 'price' => '$0', 'description' => 'Explore the product flow'],
                ['name' => 'Starter', 'price' => '$19', 'description' => 'Launch customer-facing bots'],
                ['name' => 'Pro', 'price' => '$49', 'description' => 'Scale across more traffic and use cases'],
            ],
            'invoices' => [
                ['number' => 'INV-1048', 'amount' => '$49.00', 'status' => 'Paid'],
                ['number' => 'INV-1029', 'amount' => '$49.00', 'status' => 'Paid'],
            ],
        ];
    }

    public static function pricing(): array
    {
        return [
            'hero' => [
                'title' => 'Launch AI chat support on your own domain',
                'description' => 'Preview how Ceddy AI can be positioned to prospects before LemonSqueezy checkout and real plan enforcement are wired.',
            ],
            'plans' => [
                [
                    'name' => 'Free',
                    'price' => '$0',
                    'eyebrow' => 'Explore',
                    'description' => 'Perfect for trying the product flow and seeing how the widget experience works.',
                    'features' => ['Unlimited preview chatbots', 'Sample usage views', 'Demo role switching'],
                ],
                [
                    'name' => 'Starter',
                    'price' => '$19',
                    'eyebrow' => 'Launch',
                    'description' => 'For smaller teams launching a branded support assistant on one primary site.',
                    'features' => ['Real domain embed', 'Basic usage analytics', 'Hosted billing flow'],
                ],
                [
                    'name' => 'Pro',
                    'price' => '$49',
                    'eyebrow' => 'Scale',
                    'description' => 'Best for businesses running multiple customer journeys and higher conversation volume.',
                    'features' => ['Advanced usage controls', 'Priority support', 'Billing and webhook sync'],
                ],
            ],
            'comparison' => [
                ['feature' => 'Unlimited chatbot records', 'free' => 'Preview only', 'starter' => 'Yes', 'pro' => 'Yes'],
                ['feature' => 'Widget branding', 'free' => 'Basic', 'starter' => 'Custom', 'pro' => 'Custom'],
                ['feature' => 'Usage insights', 'free' => 'Preview', 'starter' => 'Core', 'pro' => 'Advanced'],
            ],
        ];
    }

    public static function widgetPreview(string $chatbot): array
    {
        return [
            'chatbot' => [
                'id' => $chatbot,
                'name' => str($chatbot)->replace('-', ' ')->title()->toString(),
                'domain' => $chatbot === 'sales-bot' ? 'pricing.ceddyai.com' : 'ceddyai.com',
                'theme_color' => '#18181b',
            ],
            'greeting' => 'Hi there, I can answer questions about pricing, setup, and your support workflow.',
            'suggestions' => [
                'How do I add the widget to my site?',
                'Can one user create unlimited chatbots?',
                'What plan should I start with?',
            ],
            'messages' => [
                ['role' => 'assistant', 'content' => 'Welcome to the Ceddy AI widget preview. This is how the assistant can appear on a customer website.'],
                ['role' => 'user', 'content' => 'Can I install this on my own domain?'],
                ['role' => 'assistant', 'content' => 'Yes. Each chatbot is tied to a specific domain, which keeps the embed setup clean and secure.'],
                ['role' => 'user', 'content' => 'What happens after I create a bot?'],
                ['role' => 'assistant', 'content' => 'You will get an embed script, preview the widget, and later connect it to the live runtime flow.'],
            ],
        ];
    }

    public static function adminDashboard(): array
    {
        return [
            'stats' => [
                ['label' => 'Total Users', 'value' => '248', 'hint' => '32 new this month'],
                ['label' => 'Active Chatbots', 'value' => '612', 'hint' => 'Across all customer accounts'],
                ['label' => 'MRR Preview', 'value' => '$8,420', 'hint' => 'LemonSqueezy-backed estimate'],
            ],
            'recentUsers' => self::adminUsers(),
            'recentChatbots' => self::adminChatbots(),
        ];
    }

    public static function adminUsers(): array
    {
        return [
            [
                'id' => 'acme',
                'name' => 'Acme Inc',
                'email' => 'ops@acme.test',
                'role' => 'user',
                'status' => 'active',
                'chatbot_count' => 5,
            ],
            [
                'id' => 'northwind',
                'name' => 'Northwind',
                'email' => 'hello@northwind.test',
                'role' => 'user',
                'status' => 'active',
                'chatbot_count' => 2,
            ],
            [
                'id' => 'platform-admin',
                'name' => 'Platform Admin',
                'email' => 'admin@ceddyai.com',
                'role' => 'admin',
                'status' => 'active',
                'chatbot_count' => 0,
            ],
        ];
    }

    public static function adminUserDetail(string $user): array
    {
        return [
            'id' => $user,
            'name' => str($user)->replace('-', ' ')->title()->toString(),
            'email' => "{$user}@preview.test",
            'status' => 'active',
            'role' => 'user',
            'plan' => 'Pro',
            'chatbots' => self::userChatbots(),
        ];
    }

    public static function adminChatbots(): array
    {
        return [
            [
                'id' => 'support-bot',
                'name' => 'Support Bot',
                'owner' => 'Acme Inc',
                'domain' => 'support.acme.test',
                'status' => 'active',
                'created_at' => 'June 2, 2026',
            ],
            [
                'id' => 'sales-bot',
                'name' => 'Sales Bot',
                'owner' => 'Northwind',
                'domain' => 'northwind.test',
                'status' => 'draft',
                'created_at' => 'June 5, 2026',
            ],
        ];
    }

    public static function adminChatbotDetail(string $chatbot): array
    {
        return [
            'id' => $chatbot,
            'name' => str($chatbot)->replace('-', ' ')->title()->toString(),
            'owner' => 'Acme Inc',
            'domain' => 'support.acme.test',
            'status' => 'active',
            'faq_preview' => self::chatbotForm()['faqs'],
            'instructions' => self::chatbotForm()['instructions'],
        ];
    }

    public static function adminBilling(): array
    {
        return [
            'totals' => [
                ['label' => 'Active Subscriptions', 'value' => '172'],
                ['label' => 'Plan Mix', 'value' => 'Free / Starter / Pro'],
                ['label' => 'Recent Cancellations', 'value' => '6'],
            ],
            'events' => [
                ['event' => 'subscription_updated', 'source' => 'LemonSqueezy', 'status' => 'processed'],
                ['event' => 'subscription_created', 'source' => 'LemonSqueezy', 'status' => 'processed'],
            ],
        ];
    }

    public static function adminSettings(): array
    {
        return [
            'sections' => [
                ['title' => 'Branding', 'description' => 'Logo, app title, and public-facing appearance.'],
                ['title' => 'Mail', 'description' => 'Verification and billing mail configuration preview.'],
                ['title' => 'Runtime', 'description' => 'OpenAI and widget delivery controls coming next.'],
            ],
        ];
    }
}
