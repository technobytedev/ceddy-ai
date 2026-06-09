import { Link, usePage } from '@inertiajs/react';
import { Eye, Shield, UserRound } from 'lucide-react';
import { dashboard } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import type { Auth } from '@/types';

export function DemoStatusBanner() {
    const { auth } = usePage<{ auth: Auth }>().props;

    if (!auth.demo.enabled) {
        return null;
    }

    return (
        <div className="flex flex-wrap items-center gap-3 rounded-full border border-dashed border-sidebar-border/70 bg-background/80 px-3 py-2 text-xs text-muted-foreground">
            <span className="inline-flex items-center gap-2 font-medium text-foreground">
                <Eye className="size-3.5" />
                Preview mode
            </span>
            <span className="inline-flex items-center gap-1 rounded-full bg-foreground/5 px-2 py-1 font-medium text-foreground capitalize">
                {auth.demo.role === 'admin' ? (
                    <Shield className="size-3" />
                ) : (
                    <UserRound className="size-3" />
                )}
                {auth.demo.role}
            </span>
            <div className="flex items-center gap-2">
                <Link
                    href={dashboard({ query: { demo: 1, demo_role: 'user' } })}
                    className="font-medium text-foreground"
                >
                    User view
                </Link>
                <span>/</span>
                <Link
                    href={adminDashboard({
                        query: { demo: 1, demo_role: 'admin' },
                    })}
                    className="font-medium text-foreground"
                >
                    Admin view
                </Link>
            </div>
        </div>
    );
}
