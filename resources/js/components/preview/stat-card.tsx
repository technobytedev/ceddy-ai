type StatCardProps = {
    label: string;
    value: string;
    hint?: string;
};

export function StatCard({ label, value, hint }: StatCardProps) {
    return (
        <div className="rounded-[24px] border border-sidebar-border/70 bg-card p-5 shadow-sm">
            <p className="text-sm text-muted-foreground">{label}</p>
            <p className="mt-3 text-3xl font-semibold tracking-tight">{value}</p>
            {hint ? (
                <p className="mt-2 text-xs leading-5 text-muted-foreground">
                    {hint}
                </p>
            ) : null}
        </div>
    );
}
