<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import {
    Award,
    Briefcase,
    Calendar,
    Camera,
    CheckCircle2,
    Dumbbell,
    Mail,
    MapPin,
    PencilLine,
    Phone,
    RotateCw,
    Ruler,
    Scale,
    ShieldCheck,
    UserRound,
    ZoomIn,
    ZoomOut,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { Cropper } from 'vue-advanced-cropper';
import FormInputField from '@/components/forms/FormInputField.vue';
import FormSelectField from '@/components/forms/FormSelectField.vue';
import { Button } from '@/components/ui/button';
import { useAppPopup } from '@/composables/useAppPopup';
import { useProfilePictureCropper } from '@/composables/useProfilePictureCropper';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import ProfileAchievementsSection from '@/pages/profiles/components/ProfileAchievementsSection.vue';
import ProfileCertificationsSection from '@/pages/profiles/components/ProfileCertificationsSection.vue';
import { useProfileRoutes } from '@/pages/profiles/composables/useProfileRoutes';
import {
    coachStatusOptions,
    genderOptions,
    geupOptions,
    guardianRelationOptions,
} from '@/pages/profiles/profileOptions';
import type { ProfileSelectOption, ProfileUser } from '@/pages/profiles/types';
import type { BreadcrumbItem } from '@/types';
import 'vue-advanced-cropper/dist/style.css';

const props = withDefaults(
    defineProps<{
        user: ProfileUser;
        mustVerifyEmail?: boolean;
        status?: string | null;
        accountUpdateUrl: string;
        profileUpdateUrl: string;
        certificationStoreUrl: string;
        achievementStoreUrl: string;
        branches?: ProfileSelectOption[];
        groups?: ProfileSelectOption[];
    }>(),
    {
        mustVerifyEmail: false,
        status: null,
        branches: () => [],
        groups: () => [],
    },
);

const popup = useAppPopup();
const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Pengaturan', href: '/settings' },
    { title: 'Profil', href: '/settings/profile' },
];

const { certificationUpdateUrl, achievementUpdateUrl, athleteProfileUpdateUrl, coachProfileUpdateUrl } =
    useProfileRoutes({
        user: props.user,
        context: 'settings',
        accountUpdateUrl: props.accountUpdateUrl,
        profileUpdateUrl: props.profileUpdateUrl,
        certificationStoreUrl: props.certificationStoreUrl,
        achievementStoreUrl: props.achievementStoreUrl,
    });

const accountForm = useForm({
    name: props.user.name ?? '',
    email: props.user.email ?? '',
    gender: props.user.gender ?? 'MALE',
    bday: props.user.bday ?? '',
    phone: props.user.phone ?? '',
});

const profileForm = useForm({
    bio: props.user.bio ?? '',
    profile_picture: null as File | null,
});

const athleteForm = useForm({
    height_cm: String(props.user.athleteProfile?.height_cm ?? ''),
    weight_kg: String(props.user.athleteProfile?.weight_kg ?? ''),
    geup: props.user.athleteProfile?.geup ?? 'GEUP_10',
    gender: props.user.athleteProfile?.gender ?? props.user.gender ?? 'MALE',
    bday: props.user.athleteProfile?.bday ?? props.user.bday ?? '',
    phone: props.user.athleteProfile?.phone ?? props.user.phone ?? '',
    nik: props.user.athleteProfile?.nik ?? '',
    bpjs: props.user.athleteProfile?.bpjs ?? '',
    alamat: props.user.athleteProfile?.alamat ?? '',
    branch_id: String(props.user.athleteProfile?.branch_id ?? ''),
    group_id: String(props.user.athleteProfile?.group_id ?? ''),
    guardian_name: props.user.athleteProfile?.guardian_name ?? '',
    guardian_phone: props.user.athleteProfile?.guardian_phone ?? '',
    guardian_relation: props.user.athleteProfile?.guardian_relation ?? '',
});

const coachForm = useForm({
    status: props.user.coachProfile?.status ?? 'active',
    specialization: props.user.coachProfile?.specialization ?? '',
    bio: props.user.coachProfile?.bio ?? '',
});

const editingAccount = ref(false);
const editingProfile = ref(false);
const editingAthlete = ref(false);
const editingCoach = ref(false);
const photoSectionRef = ref<HTMLElement | null>(null);

const {
    selectedImage,
    cropperRef,
    profilePictureError,
    profilePictureReady,
    cropperReady,
    profilePictureFileInput,
    profilePictureWidth,
    profilePictureHeight,
    clearSelectedImage,
    onProfilePictureChange,
    editCurrentProfilePicture,
    markCropperReady,
    applyCrop,
    zoomCrop,
    rotateCrop,
    resetCrop,
    markCropDirty,
} = useProfilePictureCropper({
    onCroppedFileChange: (file) => {
        profileForm.profile_picture = file;
    },
});

const roleLabels: Record<string, string> = {
    admin: 'Admin',
    coach: 'Pelatih',
    athlete: 'Atlet',
};

const roleBadgeClasses: Record<string, string> = {
    admin: 'border-primary/25 bg-primary/10 text-primary',
    coach: 'border-amber-500/25 bg-amber-500/10 text-amber-700 dark:text-amber-300',
    athlete: 'border-emerald-500/25 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
};

const isAthlete = computed(() => props.user.roles.includes('athlete'));
const isCoach = computed(() => props.user.roles.includes('coach'));
const hasMilestones = computed(() => isAthlete.value || isCoach.value);

const beltLabel = computed(() => {
    const geup = props.user.athleteProfile?.geup;
    if (!geup) return '-';
    return geupOptions.find((option) => option.value === geup)?.label ?? geup;
});

const profileCompletion = computed(() => {
    const values = [
        props.user.name,
        props.user.email,
        props.user.gender,
        props.user.bday,
        props.user.phone,
        props.user.bio,
        props.user.profilePictureUrl,
    ];

    if (isAthlete.value) {
        values.push(
            props.user.athleteProfile?.height_cm,
            props.user.athleteProfile?.weight_kg,
            props.user.athleteProfile?.branch_id,
            props.user.athleteProfile?.group_id,
            props.user.athleteProfile?.alamat,
        );
    }

    return Math.round(
        (values.filter((value) => value !== null && value !== undefined && String(value).trim() !== '').length /
            values.length) *
            100,
    );
});

const initials = computed(() =>
    props.user.name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join(''),
);

const filteredGroups = computed(() => {
    if (!athleteForm.branch_id) return props.groups;

    return props.groups.filter((group) => {
        const option = group as ProfileSelectOption & { branch_id?: string | number | null };
        return option.branch_id === undefined || String(option.branch_id ?? '') === String(athleteForm.branch_id);
    });
});

const sectionLinks = computed(() => {
    const links: Array<{ id: string; label: string }> = [
        { id: 'section-account', label: 'Data akun' },
        { id: 'section-photo-bio', label: 'Foto 3×4 & bio' },
    ];

    if (isAthlete.value) {
        links.push({ id: 'section-athlete', label: 'Data atlet' });
    }
    if (isCoach.value) {
        links.push({ id: 'section-coach', label: 'Data pelatih' });
    }
    if (hasMilestones.value) {
        links.push({ id: 'section-milestones', label: 'Sertifikat & prestasi' });
    }

    return links;
});

function showErrors(title: string, errors: Record<string, string>): void {
    const messages = Object.values(errors).filter(Boolean);
    void popup.error(title, messages.length ? messages.join('\n') : 'Periksa data lalu coba lagi.');
}

function saveAccount(): void {
    accountForm.patch(props.accountUpdateUrl, {
        preserveScroll: true,
        onSuccess: () => {
            editingAccount.value = false;
        },
        onError: (errors) => showErrors('Data akun belum tersimpan', errors),
    });
}

async function saveProfile(): Promise<void> {
    if (selectedImage.value && !profileForm.profile_picture) {
        await applyCrop();
        if (!profileForm.profile_picture) return;
    }

    profileForm.post(props.profileUpdateUrl, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            editingProfile.value = false;
            clearSelectedImage();
            profileForm.profile_picture = null;
        },
        onError: (errors) => showErrors('Foto atau bio belum tersimpan', errors),
    });
}

function saveAthlete(): void {
    athleteForm.put(athleteProfileUpdateUrl.value, {
        preserveScroll: true,
        onSuccess: () => {
            editingAthlete.value = false;
        },
        onError: (errors) => showErrors('Data atlet belum tersimpan', errors),
    });
}

function saveCoach(): void {
    coachForm.put(coachProfileUpdateUrl.value, {
        preserveScroll: true,
        onSuccess: () => {
            editingCoach.value = false;
        },
        onError: (errors) => showErrors('Data pelatih belum tersimpan', errors),
    });
}

function cancelAccount(): void {
    accountForm.reset();
    accountForm.clearErrors();
    editingAccount.value = false;
}

function cancelProfile(): void {
    profileForm.reset();
    profileForm.clearErrors();
    clearSelectedImage();
    editingProfile.value = false;
}

function cancelAthlete(): void {
    athleteForm.reset();
    athleteForm.clearErrors();
    editingAthlete.value = false;
}

function cancelCoach(): void {
    coachForm.reset();
    coachForm.clearErrors();
    editingCoach.value = false;
}

function editCurrentPhoto(): void {
    editCurrentProfilePicture(props.user.profilePictureUrl);
}

function jumpToPhotoEditor(): void {
    editingProfile.value = true;
    photoSectionRef.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Profil" />

        <SettingsLayout>
            <div class="space-y-6">
                <!-- Profile Hero Card -->
                <section class="overflow-hidden rounded-2xl border bg-card shadow-xs">
                    <div
                        class="border-b border-border/60 bg-gradient-to-r from-primary/12 via-primary/5 to-transparent px-5 py-6 sm:px-6"
                    >
                        <div class="flex flex-col gap-5 lg:flex-row lg:items-center">
                            <div class="relative w-fit shrink-0">
                                <img
                                    v-if="props.user.profilePictureUrl"
                                    :src="props.user.profilePictureUrl"
                                    :alt="props.user.name"
                                    class="aspect-[3/4] w-28 rounded-xl border border-border/80 object-cover shadow-sm ring-2 ring-background sm:w-32"
                                />
                                <div
                                    v-else
                                    class="flex aspect-[3/4] w-28 items-center justify-center rounded-xl border border-border/80 bg-muted text-3xl font-semibold text-foreground shadow-sm ring-2 ring-background sm:w-32"
                                >
                                    {{ initials }}
                                </div>
                                <button
                                    type="button"
                                    title="Ubah foto 3×4"
                                    class="absolute -right-2 -bottom-2 inline-flex size-9 items-center justify-center rounded-full border border-border bg-background text-foreground shadow-sm transition hover:bg-accent"
                                    @click="jumpToPhotoEditor"
                                >
                                    <Camera class="size-4" />
                                </button>
                            </div>

                            <div class="min-w-0 flex-1 space-y-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        v-for="role in props.user.roles"
                                        :key="role"
                                        class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-medium"
                                        :class="
                                            roleBadgeClasses[role] ?? 'border-border bg-muted text-muted-foreground'
                                        "
                                    >
                                        <ShieldCheck class="size-3" />
                                        {{ roleLabels[role] ?? role }}
                                    </span>
                                    <span
                                        v-if="isAthlete && props.user.athleteProfile?.geup"
                                        class="inline-flex items-center gap-1 rounded-full border border-border bg-background/80 px-2.5 py-0.5 text-xs font-medium text-foreground"
                                    >
                                        <Award class="size-3 text-primary" />
                                        {{ beltLabel }}
                                    </span>
                                </div>

                                <div>
                                    <h1 class="text-2xl font-bold tracking-tight break-words sm:text-3xl">
                                        {{ props.user.name }}
                                    </h1>
                                    <p
                                        v-if="props.user.bio"
                                        class="mt-1.5 line-clamp-2 max-w-2xl text-sm leading-relaxed text-muted-foreground"
                                    >
                                        {{ props.user.bio }}
                                    </p>
                                </div>

                                <div
                                    class="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-sm text-muted-foreground"
                                >
                                    <span class="inline-flex min-w-0 items-center gap-1.5">
                                        <Mail class="size-4 shrink-0 text-muted-foreground/80" />
                                        <span class="break-all">{{ props.user.email }}</span>
                                    </span>
                                    <span v-if="props.user.phone" class="inline-flex items-center gap-1.5">
                                        <Phone class="size-4 shrink-0 text-muted-foreground/80" />
                                        {{ props.user.phone }}
                                    </span>
                                    <span v-if="props.user.bday" class="inline-flex items-center gap-1.5">
                                        <Calendar class="size-4 shrink-0 text-muted-foreground/80" />
                                        {{ props.user.bday }}
                                    </span>
                                </div>
                            </div>

                            <div
                                class="w-full rounded-xl border border-border/70 bg-background/80 p-4 backdrop-blur-xs lg:w-56"
                            >
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                                        Kelengkapan
                                    </span>
                                    <span
                                        class="text-sm font-bold"
                                        :class="
                                            profileCompletion === 100
                                                ? 'text-emerald-600 dark:text-emerald-400'
                                                : 'text-foreground'
                                        "
                                    >
                                        {{ profileCompletion }}%
                                    </span>
                                </div>
                                <div class="mt-2.5 h-2 overflow-hidden rounded-full bg-muted">
                                    <div
                                        class="h-full rounded-full transition-all duration-300"
                                        :class="profileCompletion === 100 ? 'bg-emerald-500' : 'bg-primary'"
                                        :style="{ width: `${profileCompletion}%` }"
                                    />
                                </div>
                                <p class="mt-2 text-xs leading-relaxed text-muted-foreground">
                                    {{
                                        profileCompletion === 100
                                            ? 'Profil lengkap dan siap untuk administrasi & kejuaraan.'
                                            : 'Lengkapi foto, kontak, dan data peran agar administrasi lebih mudah.'
                                    }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Athlete Quick Stats Strip -->
                    <div
                        v-if="isAthlete"
                        class="grid grid-cols-2 divide-y divide-border/60 bg-muted/20 sm:grid-cols-4 sm:divide-x sm:divide-y-0"
                    >
                        <div class="flex items-center gap-3 px-4 py-3.5 sm:px-5">
                            <div
                                class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                            >
                                <Ruler class="size-4" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs text-muted-foreground">Tinggi</p>
                                <p class="truncate text-sm font-semibold">
                                    {{
                                        props.user.athleteProfile?.height_cm
                                            ? `${props.user.athleteProfile.height_cm} cm`
                                            : '-'
                                    }}
                                </p>
                            </div>
                        </div>
                        <div
                            class="flex items-center gap-3 border-l border-border/60 px-4 py-3.5 sm:border-l-0 sm:px-5"
                        >
                            <div
                                class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                            >
                                <Scale class="size-4" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs text-muted-foreground">Berat</p>
                                <p class="truncate text-sm font-semibold">
                                    {{
                                        props.user.athleteProfile?.weight_kg
                                            ? `${props.user.athleteProfile.weight_kg} kg`
                                            : '-'
                                    }}
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 px-4 py-3.5 sm:px-5">
                            <div
                                class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                            >
                                <Award class="size-4" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs text-muted-foreground">Sabuk</p>
                                <p class="truncate text-sm font-semibold">{{ beltLabel }}</p>
                            </div>
                        </div>
                        <div
                            class="flex items-center gap-3 border-l border-border/60 px-4 py-3.5 sm:border-l-0 sm:px-5"
                        >
                            <div
                                class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                            >
                                <MapPin class="size-4" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs text-muted-foreground">Cabang / kelas</p>
                                <p class="truncate text-sm font-semibold">
                                    {{ props.user.athleteProfile?.branch?.branch_name ?? '-' }} ·
                                    {{ props.user.athleteProfile?.group?.group_name ?? '-' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Quick Section Jump Bar -->
                <nav aria-label="Bagian profil" class="flex items-center gap-2 overflow-x-auto pb-1">
                    <a
                        v-for="link in sectionLinks"
                        :key="link.id"
                        :href="`#${link.id}`"
                        class="shrink-0 rounded-full border border-border/80 bg-card px-3.5 py-1.5 text-xs font-medium text-muted-foreground transition hover:border-primary/40 hover:bg-accent hover:text-foreground"
                    >
                        {{ link.label }}
                    </a>
                </nav>

                <!-- Account & Photo/Bio Grid -->
                <div class="grid gap-6 xl:grid-cols-2">
                    <section
                        id="section-account"
                        class="scroll-mt-6 rounded-2xl border bg-card p-5 shadow-xs transition"
                        :class="editingAccount ? 'border-primary/40 ring-1 ring-primary/20' : ''"
                    >
                        <div
                            class="mb-5 flex flex-col gap-3 border-b border-border/60 pb-4 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div class="flex items-start gap-3">
                                <div
                                    class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-muted text-foreground"
                                >
                                    <UserRound class="size-4" />
                                </div>
                                <div>
                                    <h2 class="font-semibold">Data akun</h2>
                                    <p class="mt-0.5 text-xs text-muted-foreground">
                                        Nama, email, tanggal lahir, dan kontak utama.
                                    </p>
                                </div>
                            </div>
                            <Button
                                v-if="!editingAccount"
                                type="button"
                                variant="outline"
                                size="sm"
                                class="w-fit"
                                @click="editingAccount = true"
                            >
                                <PencilLine class="size-4" /> Ubah
                            </Button>
                            <span
                                v-else
                                class="w-fit rounded-full bg-primary/10 px-2.5 py-1 text-xs font-medium text-primary"
                            >
                                Sedang diubah
                            </span>
                        </div>

                        <form class="grid gap-4" @submit.prevent="saveAccount">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <FormInputField
                                    id="profile-account-name"
                                    v-model="accountForm.name"
                                    label="Nama lengkap"
                                    required
                                    :disabled="!editingAccount"
                                    :error="accountForm.errors.name"
                                />
                                <FormInputField
                                    id="profile-account-email"
                                    v-model="accountForm.email"
                                    label="Email"
                                    type="email"
                                    required
                                    :disabled="!editingAccount"
                                    :error="accountForm.errors.email"
                                />
                                <FormSelectField
                                    id="profile-account-gender"
                                    v-model="accountForm.gender"
                                    label="Jenis kelamin"
                                    :options="genderOptions"
                                    :disabled="!editingAccount"
                                    :error="accountForm.errors.gender"
                                />
                                <FormInputField
                                    id="profile-account-bday"
                                    v-model="accountForm.bday"
                                    label="Tanggal lahir"
                                    type="date"
                                    :disabled="!editingAccount"
                                    :error="accountForm.errors.bday"
                                />
                            </div>
                            <FormInputField
                                id="profile-account-phone"
                                v-model="accountForm.phone"
                                label="Nomor telepon"
                                type="tel"
                                :disabled="!editingAccount"
                                :error="accountForm.errors.phone"
                            />
                            <div
                                v-if="editingAccount"
                                class="grid gap-2 border-t border-border/60 pt-4 sm:flex sm:justify-end"
                            >
                                <Button type="button" variant="outline" @click="cancelAccount">Batal</Button>
                                <Button type="submit" :disabled="accountForm.processing">Simpan data akun</Button>
                            </div>
                        </form>
                    </section>

                    <section
                        id="section-photo-bio"
                        ref="photoSectionRef"
                        class="scroll-mt-6 rounded-2xl border bg-card p-5 shadow-xs transition"
                        :class="editingProfile ? 'border-primary/40 ring-1 ring-primary/20' : ''"
                    >
                        <div
                            class="mb-5 flex flex-col gap-3 border-b border-border/60 pb-4 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div class="flex items-start gap-3">
                                <div
                                    class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-muted text-foreground"
                                >
                                    <Camera class="size-4" />
                                </div>
                                <div>
                                    <h2 class="font-semibold">Foto 3×4 dan bio</h2>
                                    <p class="mt-0.5 text-xs text-muted-foreground">
                                        Foto disimpan sebagai JPEG 600×800 dan siap untuk kebutuhan event.
                                    </p>
                                </div>
                            </div>
                            <Button
                                v-if="!editingProfile"
                                type="button"
                                variant="outline"
                                size="sm"
                                class="w-fit"
                                @click="editingProfile = true"
                            >
                                <PencilLine class="size-4" /> Ubah
                            </Button>
                            <span
                                v-else
                                class="w-fit rounded-full bg-primary/10 px-2.5 py-1 text-xs font-medium text-primary"
                            >
                                Sedang diubah
                            </span>
                        </div>

                        <form class="grid gap-4" @submit.prevent="saveProfile">
                            <div class="grid gap-2">
                                <label for="profile-bio" class="text-sm font-medium">Bio singkat</label>
                                <textarea
                                    id="profile-bio"
                                    v-model="profileForm.bio"
                                    rows="4"
                                    placeholder="Ceritakan singkat pengalaman latihan atau target Anda..."
                                    :disabled="!editingProfile"
                                    class="rounded-xl border border-input bg-background px-3 py-2 text-sm disabled:cursor-not-allowed disabled:opacity-60"
                                />
                                <p v-if="profileForm.errors.bio" class="text-sm text-destructive">
                                    {{ profileForm.errors.bio }}
                                </p>
                            </div>

                            <div v-if="editingProfile" class="grid gap-3">
                                <label for="profile-photo-file" class="text-sm font-medium">Pilih foto</label>
                                <input
                                    id="profile-photo-file"
                                    ref="profilePictureFileInput"
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    class="min-h-11 w-full rounded-xl border border-input bg-background px-3 py-2 text-sm"
                                    @change="onProfilePictureChange"
                                />
                                <Button
                                    v-if="props.user.profilePictureUrl"
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="w-full sm:w-fit"
                                    @click="editCurrentPhoto"
                                >
                                    Atur ulang foto saat ini
                                </Button>
                                <p v-if="profilePictureError" class="text-sm text-destructive">
                                    {{ profilePictureError }}
                                </p>

                                <div v-if="selectedImage" class="grid gap-3 rounded-xl border bg-muted/20 p-3">
                                    <div class="overflow-hidden rounded-xl border bg-muted">
                                        <Cropper
                                            ref="cropperRef"
                                            :src="selectedImage"
                                            :stencil-props="{ aspectRatio: 3 / 4 }"
                                            :canvas="{ width: profilePictureWidth, height: profilePictureHeight }"
                                            class="h-80 w-full sm:h-96"
                                            image-restriction="stencil"
                                            @change="markCropDirty"
                                            @ready="markCropperReady"
                                        />
                                    </div>
                                    <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            :disabled="!cropperReady"
                                            @click="zoomCrop(1.1)"
                                        >
                                            <ZoomIn class="size-4" /> Perbesar
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            :disabled="!cropperReady"
                                            @click="zoomCrop(0.9)"
                                        >
                                            <ZoomOut class="size-4" /> Perkecil
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            :disabled="!cropperReady"
                                            @click="rotateCrop"
                                        >
                                            <RotateCw class="size-4" /> Putar
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            :disabled="!cropperReady"
                                            @click="resetCrop"
                                        >
                                            Reset
                                        </Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            class="col-span-2"
                                            :disabled="!cropperReady"
                                            @click="applyCrop"
                                        >
                                            <CheckCircle2 class="size-4" /> Gunakan crop 3×4
                                        </Button>
                                    </div>
                                    <p
                                        v-if="profilePictureReady"
                                        class="inline-flex items-center gap-2 text-sm font-medium text-emerald-600 dark:text-emerald-400"
                                    >
                                        <CheckCircle2 class="size-4" /> Foto 3×4 siap disimpan.
                                    </p>
                                </div>

                                <div class="grid gap-2 border-t border-border/60 pt-4 sm:flex sm:justify-end">
                                    <Button type="button" variant="outline" @click="cancelProfile">Batal</Button>
                                    <Button
                                        type="submit"
                                        :disabled="profileForm.processing || (!!selectedImage && !cropperReady)"
                                    >
                                        Simpan foto dan bio
                                    </Button>
                                </div>
                            </div>
                        </form>
                    </section>
                </div>

                <!-- Athlete Section -->
                <section
                    v-if="isAthlete"
                    id="section-athlete"
                    class="scroll-mt-6 rounded-2xl border bg-card p-5 shadow-xs transition"
                    :class="editingAthlete ? 'border-primary/40 ring-1 ring-primary/20' : ''"
                >
                    <div
                        class="mb-5 flex flex-col gap-3 border-b border-border/60 pb-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="flex items-start gap-3">
                            <div
                                class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"
                            >
                                <Dumbbell class="size-4" />
                            </div>
                            <div>
                                <h2 class="font-semibold">Data atlet</h2>
                                <p class="mt-0.5 text-xs text-muted-foreground">
                                    Data fisik, sabuk, keanggotaan, dan identitas administratif.
                                </p>
                            </div>
                        </div>
                        <Button
                            v-if="!editingAthlete"
                            type="button"
                            variant="outline"
                            size="sm"
                            class="w-fit"
                            @click="editingAthlete = true"
                        >
                            <PencilLine class="size-4" /> Ubah
                        </Button>
                        <span
                            v-else
                            class="w-fit rounded-full bg-primary/10 px-2.5 py-1 text-xs font-medium text-primary"
                        >
                            Sedang diubah
                        </span>
                    </div>

                    <form class="space-y-6" @submit.prevent="saveAthlete">
                        <div class="space-y-3">
                            <p class="text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                                Fisik & Sabuk
                            </p>
                            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                <FormInputField
                                    id="profile-athlete-height"
                                    v-model="athleteForm.height_cm"
                                    label="Tinggi (cm)"
                                    type="number"
                                    min="1"
                                    step="0.1"
                                    :disabled="!editingAthlete"
                                    :error="athleteForm.errors.height_cm"
                                />
                                <FormInputField
                                    id="profile-athlete-weight"
                                    v-model="athleteForm.weight_kg"
                                    label="Berat (kg)"
                                    type="number"
                                    min="1"
                                    step="0.1"
                                    :disabled="!editingAthlete"
                                    :error="athleteForm.errors.weight_kg"
                                />
                                <FormSelectField
                                    id="profile-athlete-geup"
                                    v-model="athleteForm.geup"
                                    label="Sabuk / Geup"
                                    :options="geupOptions"
                                    :disabled="!editingAthlete"
                                    :error="athleteForm.errors.geup"
                                />
                                <FormSelectField
                                    id="profile-athlete-gender"
                                    v-model="athleteForm.gender"
                                    label="Jenis kelamin"
                                    :options="genderOptions"
                                    :disabled="!editingAthlete"
                                    :error="athleteForm.errors.gender"
                                />
                            </div>
                        </div>

                        <div class="space-y-3 border-t border-border/60 pt-5">
                            <p class="text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                                Keanggotaan & Identitas
                            </p>
                            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                <FormSelectField
                                    id="profile-athlete-branch"
                                    v-model="athleteForm.branch_id"
                                    label="Cabang"
                                    :options="props.branches"
                                    :disabled="!editingAthlete"
                                    :error="athleteForm.errors.branch_id"
                                />
                                <FormSelectField
                                    id="profile-athlete-group"
                                    v-model="athleteForm.group_id"
                                    label="Kelas latihan"
                                    :options="filteredGroups"
                                    :disabled="!editingAthlete"
                                    :error="athleteForm.errors.group_id"
                                />
                                <FormInputField
                                    id="profile-athlete-bday"
                                    v-model="athleteForm.bday"
                                    label="Tanggal lahir"
                                    type="date"
                                    :disabled="!editingAthlete"
                                    :error="athleteForm.errors.bday"
                                />
                                <FormInputField
                                    id="profile-athlete-phone"
                                    v-model="athleteForm.phone"
                                    label="Nomor telepon"
                                    type="tel"
                                    :disabled="!editingAthlete"
                                    :error="athleteForm.errors.phone"
                                />
                                <FormInputField
                                    id="profile-athlete-nik"
                                    v-model="athleteForm.nik"
                                    label="NIK"
                                    :disabled="!editingAthlete"
                                    :error="athleteForm.errors.nik"
                                />
                                <FormInputField
                                    id="profile-athlete-bpjs"
                                    v-model="athleteForm.bpjs"
                                    label="BPJS"
                                    :disabled="!editingAthlete"
                                    :error="athleteForm.errors.bpjs"
                                />
                            </div>
                            <FormInputField
                                id="profile-athlete-address"
                                v-model="athleteForm.alamat"
                                label="Alamat"
                                :disabled="!editingAthlete"
                                :error="athleteForm.errors.alamat"
                            />
                        </div>

                        <div class="space-y-3 border-t border-border/60 pt-5">
                            <p class="text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                                Kontak Orang Tua / Wali
                            </p>
                            <div class="grid gap-4 sm:grid-cols-3">
                                <FormInputField
                                    id="profile-athlete-guardian-name"
                                    v-model="athleteForm.guardian_name"
                                    label="Nama orang tua / wali"
                                    :disabled="!editingAthlete"
                                    :error="athleteForm.errors.guardian_name"
                                />
                                <FormInputField
                                    id="profile-athlete-guardian-phone"
                                    v-model="athleteForm.guardian_phone"
                                    label="Telepon wali (WhatsApp)"
                                    type="tel"
                                    :disabled="!editingAthlete"
                                    :error="athleteForm.errors.guardian_phone"
                                />
                                <FormSelectField
                                    id="profile-athlete-guardian-relation"
                                    v-model="athleteForm.guardian_relation"
                                    label="Hubungan wali"
                                    :options="guardianRelationOptions"
                                    :disabled="!editingAthlete"
                                    :error="athleteForm.errors.guardian_relation"
                                />
                            </div>
                        </div>

                        <div
                            v-if="editingAthlete"
                            class="grid gap-2 border-t border-border/60 pt-4 sm:flex sm:justify-end"
                        >
                            <Button type="button" variant="outline" @click="cancelAthlete">Batal</Button>
                            <Button type="submit" :disabled="athleteForm.processing">Simpan data atlet</Button>
                        </div>
                    </form>
                </section>

                <!-- Coach Section -->
                <section
                    v-if="isCoach"
                    id="section-coach"
                    class="scroll-mt-6 rounded-2xl border bg-card p-5 shadow-xs transition"
                    :class="editingCoach ? 'border-primary/40 ring-1 ring-primary/20' : ''"
                >
                    <div
                        class="mb-5 flex flex-col gap-3 border-b border-border/60 pb-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="flex items-start gap-3">
                            <div
                                class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400"
                            >
                                <Briefcase class="size-4" />
                            </div>
                            <div>
                                <h2 class="font-semibold">Data pelatih</h2>
                                <p class="mt-0.5 text-xs text-muted-foreground">
                                    Status, spesialisasi, dan profil profesional.
                                </p>
                            </div>
                        </div>
                        <Button
                            v-if="!editingCoach"
                            type="button"
                            variant="outline"
                            size="sm"
                            class="w-fit"
                            @click="editingCoach = true"
                        >
                            <PencilLine class="size-4" /> Ubah
                        </Button>
                        <span
                            v-else
                            class="w-fit rounded-full bg-primary/10 px-2.5 py-1 text-xs font-medium text-primary"
                        >
                            Sedang diubah
                        </span>
                    </div>

                    <form class="grid gap-4" @submit.prevent="saveCoach">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <FormSelectField
                                id="profile-coach-status"
                                v-model="coachForm.status"
                                label="Status"
                                :options="coachStatusOptions"
                                :disabled="!editingCoach"
                                :error="coachForm.errors.status"
                            />
                            <FormInputField
                                id="profile-coach-specialization"
                                v-model="coachForm.specialization"
                                label="Spesialisasi"
                                :disabled="!editingCoach"
                                :error="coachForm.errors.specialization"
                            />
                        </div>
                        <div class="grid gap-2">
                            <label for="profile-coach-bio" class="text-sm font-medium">Bio pelatih</label>
                            <textarea
                                id="profile-coach-bio"
                                v-model="coachForm.bio"
                                rows="4"
                                :disabled="!editingCoach"
                                class="rounded-xl border border-input bg-background px-3 py-2 text-sm disabled:opacity-60"
                            />
                            <p v-if="coachForm.errors.bio" class="text-sm text-destructive">
                                {{ coachForm.errors.bio }}
                            </p>
                        </div>
                        <div
                            v-if="editingCoach"
                            class="grid gap-2 border-t border-border/60 pt-4 sm:flex sm:justify-end"
                        >
                            <Button type="button" variant="outline" @click="cancelCoach">Batal</Button>
                            <Button type="submit" :disabled="coachForm.processing">Simpan data pelatih</Button>
                        </div>
                    </form>
                </section>

                <!-- Certifications & Achievements -->
                <div v-if="hasMilestones" id="section-milestones" class="scroll-mt-6 space-y-6">
                    <ProfileCertificationsSection
                        :certifications="props.user.certifications"
                        :can-manage="true"
                        :store-url="props.certificationStoreUrl"
                        :update-url="certificationUpdateUrl"
                    />

                    <ProfileAchievementsSection
                        :achievements="props.user.achievements"
                        :can-manage="true"
                        :store-url="props.achievementStoreUrl"
                        :update-url="achievementUpdateUrl"
                    />
                </div>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
