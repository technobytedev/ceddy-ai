import { Head } from '@inertiajs/react';
import { DemoRoleSwitcher } from '@/components/preview/demo-role-switcher';
import { PageHeader } from '@/components/preview/page-header';
import { settings as adminSettings } from '@/routes/admin';

type AdminSettingsProps = {
    settings: {
        sections: Array<{ title: string; description: string }>;
    };
};

export default function AdminSettingsPage({ settings }: AdminSettingsProps) {
    return (
        <>
            <Head title="Admin Settings" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <PageHeader
                    eyebrow="Admin Preview"
                    title="Platform settings"
                    description="Reserve space for future platform controls while giving you a full visual pass across the admin shell."
                    actions={<DemoRoleSwitcher />}
                />
                <div className="grid gap-4 md:grid-cols-3">
                    {settings.sections.map((section) => (
                        <div
                            key={section.title}
                            className="rounded-[28px] border border-sidebar-border/70 bg-card p-6 shadow-sm"
                        >
                            <h2 className="text-lg font-semibold">
                                {section.title}
                            </h2>
                            <p className="mt-3 text-sm leading-6 text-muted-foreground">
                                {section.description}
                            </p>
                        </div>
                    ))}
                </div>
            </div>
        </>
    );
}

AdminSettingsPage.layout = {
    breadcrumbs: [
        {
            title: 'Settings',
            href: adminSettings({ query: { demo: 1, demo_role: 'admin' } }),
        },
    ],
};
