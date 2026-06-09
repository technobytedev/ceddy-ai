import { Head } from '@inertiajs/react';
import { DemoRoleSwitcher } from '@/components/preview/demo-role-switcher';
import { PageHeader } from '@/components/preview/page-header';
import { StatCard } from '@/components/preview/stat-card';
import { billing as adminBilling } from '@/routes/admin';

type AdminBillingProps = {
    billing: {
        totals: Array<{ label: string; value: string }>;
        events: Array<{ event: string; source: string; status: string }>;
    };
};

export default function AdminBillingPage({ billing }: AdminBillingProps) {
    return (
        <>
            <Head title="Admin Billing" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    eyebrow="Admin Preview"
                    title="Billing overview"
                    description="Preview how platform-level subscription activity and webhook health can be surfaced to operators."
                    actions={<DemoRoleSwitcher />}
                />
                <div className="grid gap-4 md:grid-cols-3">
                    {billing.totals.map((total) => (
                        <StatCard key={total.label} label={total.label} value={total.value} />
                    ))}
                </div>
                <section className="rounded-[28px] border border-sidebar-border/70 bg-card p-6 shadow-sm">
                    <h2 className="text-lg font-semibold">Recent billing events</h2>
                    <div className="mt-4 grid gap-3">
                        {billing.events.map((event) => (
                            <div
                                key={`${event.event}-${event.source}`}
                                className="grid grid-cols-[1fr_1fr_auto] gap-4 rounded-[20px] border border-sidebar-border/70 bg-background/70 px-4 py-3"
                            >
                                <span className="font-medium">{event.event}</span>
                                <span className="text-sm text-muted-foreground">{event.source}</span>
                                <span className="rounded-full bg-foreground/5 px-2.5 py-1 text-xs font-medium capitalize">
                                    {event.status}
                                </span>
                            </div>
                        ))}
                    </div>
                </section>
            </div>
        </>
    );
}

AdminBillingPage.layout = {
    breadcrumbs: [
        {
            title: 'Billing',
            href: adminBilling({ query: { demo: 1, demo_role: 'admin' } }),
        },
    ],
};
