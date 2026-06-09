import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, Check } from 'lucide-react';
import { dashboard, login, pricing, register } from '@/routes';
import type { Auth } from '@/types';

type PricingPageProps = {
    pricing: {
        hero: {
            title: string;
            description: string;
        };
        plans: Array<{
            name: string;
            price: string;
            eyebrow: string;
            description: string;
            features: string[];
        }>;
        comparison: Array<{
            feature: string;
            free: string;
            starter: string;
            pro: string;
        }>;
    };
};

export default function PricingPage({ pricing: pricingData }: PricingPageProps) {
    const { auth } = usePage<{ auth: Auth }>().props;

    return (
        <>
            <Head title="Pricing" />
            <div className="min-h-screen bg-[#f7f2e8] text-[#1f1b16]">
                <div className="mx-auto max-w-6xl px-6 py-8">
                    <header className="flex flex-col gap-4 border-b border-black/10 pb-6 md:flex-row md:items-center md:justify-between">
                        <div>
                            <p className="text-xs font-semibold uppercase tracking-[0.28em] text-[#7a5d39]">
                                Ceddy AI
                            </p>
                            <h1 className="mt-2 text-4xl font-semibold tracking-tight">
                                {pricingData.hero.title}
                            </h1>
                            <p className="mt-3 max-w-2xl text-sm leading-7 text-[#6c6257]">
                                {pricingData.hero.description}
                            </p>
                        </div>
                        <div className="flex items-center gap-3">
                            {auth.user ? (
                                <Link
                                    href={dashboard()}
                                    className="rounded-full border border-black/15 px-5 py-2 text-sm font-medium"
                                >
                                    Dashboard
                                </Link>
                            ) : (
                                <>
                                    <Link
                                        href={login()}
                                        className="rounded-full border border-black/15 px-5 py-2 text-sm font-medium"
                                    >
                                        Log in
                                    </Link>
                                    <Link
                                        href={register()}
                                        className="rounded-full bg-[#1f1b16] px-5 py-2 text-sm font-medium text-white"
                                    >
                                        Start free
                                    </Link>
                                </>
                            )}
                        </div>
                    </header>

                    <section className="grid gap-6 py-10 lg:grid-cols-3">
                        {pricingData.plans.map((plan) => (
                            <div
                                key={plan.name}
                                className={`rounded-[32px] border p-8 shadow-sm ${
                                    plan.name === 'Pro'
                                        ? 'border-[#1f1b16] bg-[#1f1b16] text-white'
                                        : 'border-black/10 bg-white'
                                }`}
                            >
                                <p className={`text-xs font-semibold uppercase tracking-[0.24em] ${plan.name === 'Pro' ? 'text-white/70' : 'text-[#8a6b46]'}`}>
                                    {plan.eyebrow}
                                </p>
                                <h2 className="mt-4 text-3xl font-semibold">{plan.name}</h2>
                                <p className={`mt-2 text-sm ${plan.name === 'Pro' ? 'text-white/75' : 'text-[#6c6257]'}`}>
                                    {plan.description}
                                </p>
                                <p className="mt-6 text-4xl font-semibold tracking-tight">
                                    {plan.price}
                                    <span className={`text-base font-medium ${plan.name === 'Pro' ? 'text-white/70' : 'text-[#6c6257]'}`}>
                                        /mo
                                    </span>
                                </p>
                                <div className="mt-6 space-y-3">
                                    {plan.features.map((feature) => (
                                        <div key={feature} className="flex items-start gap-3">
                                            <Check className="mt-0.5 size-4 shrink-0" />
                                            <span className="text-sm leading-6">{feature}</span>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        ))}
                    </section>

                    <section className="overflow-hidden rounded-[32px] border border-black/10 bg-white shadow-sm">
                        <div className="grid grid-cols-[1.3fr_1fr_1fr_1fr] gap-4 border-b border-black/10 px-6 py-4 text-xs font-semibold uppercase tracking-[0.2em] text-[#8a6b46]">
                            <span>Feature</span>
                            <span>Free</span>
                            <span>Starter</span>
                            <span>Pro</span>
                        </div>
                        {pricingData.comparison.map((row) => (
                            <div
                                key={row.feature}
                                className="grid grid-cols-[1.3fr_1fr_1fr_1fr] gap-4 border-b border-black/5 px-6 py-4 text-sm last:border-b-0"
                            >
                                <span className="font-medium">{row.feature}</span>
                                <span>{row.free}</span>
                                <span>{row.starter}</span>
                                <span>{row.pro}</span>
                            </div>
                        ))}
                    </section>

                    <section className="mt-10 rounded-[32px] bg-[#e9dcc6] px-8 py-10">
                        <div className="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                            <div>
                                <h2 className="text-2xl font-semibold">
                                    Ready to preview the full product flow?
                                </h2>
                                <p className="mt-2 text-sm text-[#5f554b]">
                                    Jump into the portal preview and switch
                                    between user and admin views instantly.
                                </p>
                            </div>
                            <Link
                                href={auth.user ? dashboard() : register()}
                                className="inline-flex items-center gap-2 rounded-full bg-[#1f1b16] px-5 py-3 text-sm font-medium text-white"
                            >
                                Open preview
                                <ArrowRight className="size-4" />
                            </Link>
                        </div>
                    </section>
                </div>
            </div>
        </>
    );
}

PricingPage.layout = {
    breadcrumbs: [
        {
            title: 'Pricing',
            href: pricing(),
        },
    ],
};
