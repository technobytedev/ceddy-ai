import { Head, Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { DemoRoleSwitcher } from '@/components/preview/demo-role-switcher';
import { PageHeader } from '@/components/preview/page-header';
import { StatCard } from '@/components/preview/stat-card';
import { index as chatbotsIndex } from '@/routes/chatbots';
import { dashboard } from '@/routes';

type DashboardProps = {
    stats: Array<{
        label: string;
        value: string;
        hint?: string;
    }>;
    recentChatbots: Array<{
        id: string;
        name: string;
        domain: string;
        status: string;
        faq_count: number;
        updated_at: string;
    }>;
};

export default function Dashboard({ stats, recentChatbots }: DashboardProps) {
    return (
        <>
            <Head title="Dashboard" />
            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
                <PageHeader
                    eyebrow="User Preview"
                    title="Your chatbot command center"
                    description="Review the health of your active bots, jump into setup work, and preview the main user flow before backend wiring is complete."
                    actions={<DemoRoleSwitcher />}
                />
                <div className="grid gap-4 md:grid-cols-3">
                    {stats.map((stat) => (
                        <StatCard
                            key={stat.label}
                            label={stat.label}
                            value={stat.value}
                            hint={stat.hint}
                        />
                    ))}
                </div>
                <section className="rounded-[28px] border border-sidebar-border/70 bg-card p-6 shadow-sm">
                    <div className="flex items-center justify-between gap-3">
                        <div>
                            <h2 className="text-lg font-semibold">
                                Recent chatbots
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                Continue setup, review domains, and open the
                                embed-script detail view.
                            </p>
                        </div>
                        <Link
                            href={chatbotsIndex({
                                query: { demo: 1, demo_role: 'user' },
                            })}
                            className="inline-flex items-center gap-2 text-sm font-medium text-foreground"
                        >
                            View all
                            <ArrowRight className="size-4" />
                        </Link>
                    </div>
                    <div className="mt-5 grid gap-4 lg:grid-cols-3">
                        {recentChatbots.map((chatbot) => (
                            <div
                                key={chatbot.id}
                                className="rounded-[24px] border border-sidebar-border/70 bg-background/70 p-5"
                            >
                                <div className="flex items-start justify-between gap-3">
                                    <div>
                                        <p className="font-medium text-foreground">
                                            {chatbot.name}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            {chatbot.domain}
                                        </p>
                                    </div>
                                    <span className="rounded-full bg-foreground/5 px-2.5 py-1 text-xs font-medium capitalize text-foreground">
                                        {chatbot.status}
                                    </span>
                                </div>
                                <div className="mt-6 flex items-center justify-between text-sm text-muted-foreground">
                                    <span>{chatbot.faq_count} FAQs</span>
                                    <span>{chatbot.updated_at}</span>
                                </div>
                            </div>
                        ))}
                    </div>
                </section>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
