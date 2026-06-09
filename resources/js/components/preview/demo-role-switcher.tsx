import { Link, usePage } from '@inertiajs/react';
import { Shield, UserRound } from 'lucide-react';
import { dashboard } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import type { Auth } from '@/types';

export function DemoRoleSwitcher() {
    const { auth } = usePage<{ auth: Auth }>().props;

    if (!auth.demo.enabled) {
        return null;
    }

    return (
        <div className="inline-flex items-center gap-1 rounded-full border border-dashed border-sidebar-border/70 bg-background/80 p-1">
            <Link
                href={dashboard({
                    query: { demo: 1, demo_role: 'user' },
                })}
                className={`inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-medium transition ${
                    auth.demo.role === 'user'
                        ? 'bg-foreground text-background'
                        : 'text-muted-foreground hover:text-foreground'
                }`}
            >
                <UserRound className="size-3.5" />
                User
            </Link>
            <Link
                href={adminDashboard({
                    query: { demo: 1, demo_role: 'admin' },
                })}
                className={`inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-medium transition ${
                    auth.demo.role === 'admin'
                        ? 'bg-foreground text-background'
                        : 'text-muted-foreground hover:text-foreground'
                }`}
            >
                <Shield className="size-3.5" />
                Admin
            </Link>
        </div>
    );
}
