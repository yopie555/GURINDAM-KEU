<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    LayoutDashboard, Wallet, TrendingUp, ShoppingBag, ArrowLeftRight, CheckSquare,
    Building2, FolderTree, BookOpen, Calendar, UploadCloud, BarChart3,
    FileSpreadsheet, Globe, Users, Shield, History, Settings, LogOut, Menu, X, Landmark, ExternalLink
} from 'lucide-vue-next';
import SimulationBanner from '@/Components/UI/SimulationBanner.vue';
import ToastContainer from '@/Components/UI/ToastContainer.vue';
import { useAuth } from '@/Composables/useAuth';

const mobileMenuOpen = ref(false);
const page = usePage();
const { user, isSimulation, hasPermission } = useAuth();

const currentPath = computed(() => page.url.split('?')[0]);

const navGroups = computed(() => [
    {
        label: 'Utama',
        items: [
            { label: 'Dashboard', href: '/admin/dashboard', icon: LayoutDashboard, perm: 'dashboard.view' },
        ],
    },
    {
        label: 'Keuangan Daerah',
        items: [
            { label: 'APBD & Anggaran', href: '/admin/budgets', icon: Wallet, perm: 'budget.view' },
            { label: 'Pendapatan', href: '/admin/revenues', icon: TrendingUp, perm: 'realization.view' },
            { label: 'Belanja', href: '/admin/expenditures', icon: ShoppingBag, perm: 'realization.view' },
            { label: 'Pembiayaan', href: '/admin/financing', icon: ArrowLeftRight, perm: 'realization.view' },
            { label: 'Realisasi', href: '/admin/realizations', icon: CheckSquare, perm: 'realization.view' },
        ],
    },
    {
        label: 'Organisasi & Master',
        items: [
            { label: 'OPD', href: '/admin/opds', icon: Building2, perm: 'master.view' },
            { label: 'Program & Kegiatan', href: '/admin/programs', icon: FolderTree, perm: 'master.view' },
            { label: 'Kode Rekening', href: '/admin/account-codes', icon: BookOpen, perm: 'master.view' },
            { label: 'Tahun Anggaran', href: '/admin/fiscal-years', icon: Calendar, perm: 'master.view' },
        ],
    },
    {
        label: 'Data & Analitik',
        items: [
            { label: 'Import & Validasi', href: '/admin/imports', icon: UploadCloud, perm: 'import.view' },
            { label: 'Analitik Lanjutan', href: '/admin/analytics', icon: BarChart3, perm: 'analytics.view' },
            { label: 'Laporan', href: '/admin/reports', icon: FileSpreadsheet, perm: 'report.view' },
            { label: 'Publikasi Portal', href: '/admin/publications', icon: Globe, perm: 'publication.view' },
        ],
    },
    {
        label: 'Administrasi',
        items: [
            { label: 'Pengguna', href: '/admin/users', icon: Users, perm: 'user.manage' },
            { label: 'Role & Permission', href: '/admin/roles', icon: Shield, perm: 'user.manage' },
            { label: 'Audit Trail', href: '/admin/audit-logs', icon: History, perm: 'audit.view' },
            { label: 'Pengaturan', href: '/admin/settings', icon: Settings, perm: 'settings.manage' },
        ],
    },
].map(group => ({
    ...group,
    items: group.items.filter(item => hasPermission(item.perm)),
})).filter(group => group.items.length > 0));

function isActive(href) {
    return currentPath.value === href || currentPath.value.startsWith(href + '/');
}

function logout() {
    router.post('/logout');
}
</script>

<template>
    <div class="min-h-screen flex bg-[#F4F6FA] text-slate-800">
        <!-- Desktop Sidebar -->
        <aside class="hidden lg:flex lg:w-64 lg:flex-col lg:fixed lg:inset-y-0 bg-[#142D4E] text-white">
            <div class="flex items-center gap-3 px-5 py-4 border-b border-white/10">
                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#2563EB]">
                    <Landmark class="h-5 w-5" aria-hidden="true" />
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-bold tracking-tight truncate">GURINDAM-KEU</p>
                    <p class="text-[11px] text-slate-300 truncate">Manajemen Internal</p>
                </div>
            </div>

            <nav aria-label="Navigasi internal" class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
                <div v-for="group in navGroups" :key="group.label">
                    <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        {{ group.label }}
                    </p>
                    <ul class="space-y-0.5">
                        <li v-for="item in group.items" :key="item.href">
                            <Link
                                :href="item.href"
                                :aria-current="isActive(item.href) ? 'page' : undefined"
                                :class="[
                                    'flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium transition',
                                    isActive(item.href)
                                        ? 'bg-[#2563EB] text-white shadow-xs'
                                        : 'text-slate-200 hover:bg-white/10 hover:text-white',
                                ]"
                            >
                                <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                                <span class="truncate">{{ item.label }}</span>
                            </Link>
                        </li>
                    </ul>
                </div>
            </nav>

            <div class="border-t border-white/10 p-3">
                <Link
                    href="/"
                    class="flex items-center justify-between rounded-lg px-3 py-2 text-xs font-medium text-slate-300 hover:bg-white/10 hover:text-white"
                >
                    <span>Portal Publik</span>
                    <ExternalLink class="h-3.5 w-3.5" aria-hidden="true" />
                </Link>
            </div>
        </aside>

        <!-- Mobile Drawer -->
        <div v-if="mobileMenuOpen" class="fixed inset-0 z-40 flex lg:hidden">
            <div class="fixed inset-0 bg-slate-900/60" @click="mobileMenuOpen = false" />
            <aside class="relative flex w-72 max-w-[85vw] flex-col bg-[#142D4E] text-white shadow-xl">
                <div class="flex items-center justify-between px-4 py-4 border-b border-white/10">
                    <span class="font-bold">GURINDAM-KEU</span>
                    <button type="button" aria-label="Tutup menu" class="rounded p-1 hover:bg-white/10" @click="mobileMenuOpen = false">
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
                    <div v-for="group in navGroups" :key="group.label">
                        <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            {{ group.label }}
                        </p>
                        <ul class="space-y-0.5">
                            <li v-for="item in group.items" :key="item.href">
                                <Link
                                    :href="item.href"
                                    class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium text-slate-200 hover:bg-white/10"
                                    @click="mobileMenuOpen = false"
                                >
                                    <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                                    <span>{{ item.label }}</span>
                                </Link>
                            </li>
                        </ul>
                    </div>
                </nav>
            </aside>
        </div>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 lg:pl-64">
            <header class="sticky top-0 z-20 flex items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 py-3 sm:px-6">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        aria-label="Buka navigasi"
                        class="rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-slate-50 lg:hidden"
                        @click="mobileMenuOpen = true"
                    >
                        <Menu class="h-5 w-5" />
                    </button>
                    <SimulationBanner v-if="isSimulation" compact />
                    <span v-if="user && !user.has_global_opd_access" class="hidden sm:inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700 border border-blue-200">
                        Cakupan Terbatas OPD ({{ user.allowed_opd_ids?.length || 0 }})
                    </span>
                </div>

                <div class="flex items-center gap-3">
                    <div class="text-right hidden sm:block">
                        <p class="text-xs font-semibold text-[#142D4E]">{{ user?.name }}</p>
                        <p class="text-[11px] text-slate-500">{{ user?.role_labels?.join(', ') }}</p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                        @click="logout"
                    >
                        <LogOut class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Keluar</span>
                    </button>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6 lg:p-8 space-y-6 max-w-full">
                <SimulationBanner v-if="isSimulation" />
                <slot />
            </main>
        </div>

        <ToastContainer />
    </div>
</template>
