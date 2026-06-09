import type React from 'react';

type PageHeaderProps = {
    eyebrow?: string;
    title: string;
    description: string;
    actions?: React.ReactNode;
};

export function PageHeader({
    eyebrow,
    title,
    description,
    actions,
}: PageHeaderProps) {
    return (
        <div className="flex flex-col gap-4 rounded-[28px] border border-sidebar-border/70 bg-background/80 p-6 shadow-sm md:flex-row md:items-end md:justify-between">
            <div className="space-y-2">
                {eyebrow ? (
                    <p className="text-xs font-semibold uppercase tracking-[0.28em] text-muted-foreground">
                        {eyebrow}
                    </p>
                ) : null}
                <div className="space-y-1">
                    <h1 className="text-3xl font-semibold tracking-tight text-foreground">
                        {title}
                    </h1>
                    <p className="max-w-2xl text-sm leading-6 text-muted-foreground">
                        {description}
                    </p>
                </div>
            </div>
            {actions ? <div className="flex items-center gap-3">{actions}</div> : null}
        </div>
    );
}
