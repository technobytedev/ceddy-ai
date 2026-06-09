import { Head } from '@inertiajs/react';
import { DemoRoleSwitcher } from '@/components/preview/demo-role-switcher';
import { PageHeader } from '@/components/preview/page-header';
import { StatCard } from '@/components/preview/stat-card';
import { usage } from '@/routes';

type UsageProps = {
    summary: {
        totals: Array<{ label: string; value: string }>;
        days: Array<{ day: string; conversations: number }>;
    };
};

export default function UsagePage({ summary }: UsageProps) {
    return (
        <>
            <Head title="Usage" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    eyebrow="Usage Preview"
                    title="Usage overview"
                    description="Preview how conversations, message volume, and estimated cost can be presented back to customers."
                    actions={<DemoRoleSwitcher />}
                />
                <div className="grid gap-4 md:grid-cols-3">
                    {summary.totals.map((stat) => (
                        <StatCard key={stat.label} label={stat.label} value={stat.value} />
                    ))}
                </div>
                <section className="rounded-[28px] border border-sidebar-border/70 bg-card p-6 shadow-sm">
                    <h2 className="text-lg font-semibold">Conversation trend</h2>
                    <div className="mt-4 grid gap-3">
                        {summary.days.map((day) => (
                            <div key={day.day} className="grid grid-cols-[56px_1fr_64px] items-center gap-4">
                                <span className="text-sm text-muted-foreground">{day.day}</span>
                                <div className="h-3 rounded-full bg-foreground/10">
                                    <div
                                        className="h-3 rounded-full bg-foreground"
                                        style={{ width: `${Math.min(day.conversations / 2.5, 100)}%` }}
                                    />
                                </div>
                                <span className="text-right text-sm font-medium">{day.conversations}</span>
                            </div>
                        ))}
                    </div>
                </section>
            </div>
        </>
    );
}

UsagePage.layout = {
    breadcrumbs: [
        {
            title: 'Usage',
            href: usage({ query: { demo: 1, demo_role: 'user' } }),
        },
    ],
};
