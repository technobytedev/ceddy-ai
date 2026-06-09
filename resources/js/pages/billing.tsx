import { Head, Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { DemoRoleSwitcher } from '@/components/preview/demo-role-switcher';
import { PageHeader } from '@/components/preview/page-header';
import { billing, pricing } from '@/routes';

type BillingPageProps = {
    billing: {
        current_plan: { name: string; price: string; status: string };
        plans: Array<{ name: string; price: string; description: string }>;
        invoices: Array<{ number: string; amount: string; status: string }>;
    };
};

export default function BillingPage({ billing: billingData }: BillingPageProps) {
    return (
        <>
            <Head title="Billing" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    eyebrow="Billing Preview"
                    title="Subscription and plans"
                    description="Review how account-level billing, plan upgrades, and invoice history can look before LemonSqueezy goes live."
                    actions={<DemoRoleSwitcher />}
                />
                <div className="grid gap-6 xl:grid-cols-[0.8fr_1.2fr]">
                    <section className="rounded-[28px] border border-sidebar-border/70 bg-card p-6 shadow-sm">
                        <p className="text-sm text-muted-foreground">Current plan</p>
                        <h2 className="mt-3 text-3xl font-semibold tracking-tight">
                            {billingData.current_plan.name}
                        </h2>
                        <p className="mt-2 text-sm text-muted-foreground">
                            {billingData.current_plan.price} • {billingData.current_plan.status}
                        </p>
                    </section>
                    <section className="grid gap-4 md:grid-cols-3">
                        {billingData.plans.map((plan) => (
                            <div key={plan.name} className="rounded-[28px] border border-sidebar-border/70 bg-card p-6 shadow-sm">
                                <p className="text-sm text-muted-foreground">{plan.name}</p>
                                <p className="mt-3 text-2xl font-semibold">{plan.price}</p>
                                <p className="mt-2 text-sm leading-6 text-muted-foreground">
                                    {plan.description}
                                </p>
                            </div>
                        ))}
                    </section>
                </div>
                <section className="rounded-[28px] border border-sidebar-border/70 bg-card p-6 shadow-sm">
                    <div className="flex items-center justify-between gap-3">
                        <h2 className="text-lg font-semibold">
                            Invoice preview
                        </h2>
                        <Link
                            href={pricing()}
                            className="inline-flex items-center gap-2 text-sm font-medium text-foreground"
                        >
                            Compare plans
                            <ArrowRight className="size-4" />
                        </Link>
                    </div>
                    <div className="mt-4 grid gap-3">
                        {billingData.invoices.map((invoice) => (
                            <div
                                key={invoice.number}
                                className="grid grid-cols-[1fr_auto_auto] items-center gap-4 rounded-[20px] border border-sidebar-border/70 bg-background/70 px-4 py-3"
                            >
                                <span className="font-medium">{invoice.number}</span>
                                <span className="text-sm text-muted-foreground">{invoice.amount}</span>
                                <span className="rounded-full bg-foreground/5 px-2.5 py-1 text-xs font-medium">
                                    {invoice.status}
                                </span>
                            </div>
                        ))}
                    </div>
                </section>
            </div>
        </>
    );
}

BillingPage.layout = {
    breadcrumbs: [
        {
            title: 'Billing',
            href: billing({ query: { demo: 1, demo_role: 'user' } }),
        },
    ],
};
