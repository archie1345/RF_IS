<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Award, Calendar, Mail, MapPin, Phone, Ruler, Scale, ShieldCheck } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Cropper } from 'vue-advanced-cropper';
import FormInputField from '@/components/forms/FormInputField.vue';
import FormSelectField from '@/components/forms/FormSelectField.vue';
import { Button } from '@/components/ui/button';
import { useProfilePictureCropper } from '@/composables/useProfilePictureCropper';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import ProfileAchievementsSection from '@/pages/profiles/components/ProfileAchievementsSection.vue';
import ProfileCertificationsSection from '@/pages/profiles/components/ProfileCertificationsSection.vue';
import ProfileRoleDetailsSection from '@/pages/profiles/components/ProfileRoleDetailsSection.vue';
import ProfileSaveErrorAlert from '@/pages/profiles/components/ProfileSaveErrorAlert.vue';
import { useProfileRoutes } from '@/pages/profiles/composables/useProfileRoutes';
import {
    coachStatusOptions,
    genderOptions,
    geupOptions,
    guardianRelationOptions,
} from '@/pages/profiles/profileOptions';
import type { ProfileSelectOption, ProfileUser } from '@/pages/profiles/types';
import { dashboard } from '@/routes';
import { edit as profileEdit } from '@/routes/profile';
import { index as usersIndex, show as userShow } from '@/routes/users';
import type { BreadcrumbItem } from '@/types';
import 'vue-advanced-cropper/dist/style.css';

const props = withDefaults(
    defineProps<{
        user: ProfileUser;
        context?: 'admin' | 'settings';
        canEditAccount?: boolean;
        canEditRoleProfiles?: boolean;
        accountUpdateUrl?: string;
        profileUpdateUrl?: string;
        certificationStoreUrl?: string;
        achievementStoreUrl?: string;
        passwordUpdateUrl?: string | null;
        branches?: ProfileSelectOption[];
        groups?: ProfileSelectOption[];
    }>(),
    {
        context: 'admin',
        canEditAccount: false,
        canEditRoleProfiles: true,
        branches: () => [],
        groups: () => [],
    },
);

const {
    isSettingsContext,
    accountUpdateUrl,
    profileUpdateUrl,
    certificationStoreUrl,
    achievementStoreUrl,
    certificationUpdateUrl,
    achievementUpdateUrl,
    athleteProfileUpdateUrl,
    coachProfileUpdateUrl,
} = useProfileRoutes({
    user: props.user,
    context: props.context,
    accountUpdateUrl: props.accountUpdateUrl,
    profileUpdateUrl: props.profileUpdateUrl,
    certificationStoreUrl: props.certificationStoreUrl,
    achievementStoreUrl: props.achievementStoreUrl,
});

const breadcrumbs = computed<BreadcrumbItem[]>(() =>
    isSettingsContext.value
        ? [{ title: 'Profile settings', href: profileEdit.url() }]
        : [
              { title: 'Beranda', href: dashboard.url() },
              { title: 'Data Atlet', href: usersIndex.url() },
              { title: props.user.name, href: userShow.url(props.user.id) },
          ],
);

const pageShell = computed(() => (isSettingsContext.value ? SettingsLayout : 'div'));
const pageShellClass = computed(() => (isSettingsContext.value ? '' : 'flex flex-1 flex-col gap-6 p-4 md:p-6'));
const pageContentClass = computed(() => (isSettingsContext.value ? 'flex flex-1 flex-col gap-6' : 'contents'));
const canEditRoleProfiles = computed(() => props.canEditRoleProfiles);
const isAthlete = computed(() => props.user.roles.includes('athlete'));
const isCoach = computed(() => props.user.roles.includes('coach'));
const hasRoleDetails = computed(() => isAthlete.value || isCoach.value);
const shouldShowMilestones = computed(() => isAthlete.value || isCoach.value);
const canManageMilestones = computed(() => shouldShowMilestones.value);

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

const beltLabel = computed(() => {
    const geup = props.user.athleteProfile?.geup;
    if (!geup) return '-';
    return geupOptions.find((option) => option.value === geup)?.label ?? geup;
});

const initials = computed(() =>
    props.user.name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join(''),
);

const isEditingProfile = ref(false);
const isEditingAccount = ref(false);
const isEditingAthlete = ref(false);
const isEditingCoach = ref(false);
const saveError = ref<{
    title: string;
    message: string;
    fields: string[];
} | null>(null);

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

const athleteForm = useForm({
    height_cm: String(props.user.athleteProfile?.height_cm ?? ''),
    weight_kg: String(props.user.athleteProfile?.weight_kg ?? ''),
    geup: props.user.athleteProfile?.geup ?? 'GEUP_10',
    nik: props.user.athleteProfile?.nik ?? '',
    bpjs: props.user.athleteProfile?.bpjs ?? '',
    alamat: props.user.athleteProfile?.alamat ?? '',
    branch_id: String(props.user.athleteProfile?.branch_id ?? props.branches[0]?.value ?? ''),
    group_id: String(props.user.athleteProfile?.group_id ?? props.groups[0]?.value ?? ''),
    guardian_name: props.user.athleteProfile?.guardian_name ?? '',
    guardian_phone: props.user.athleteProfile?.guardian_phone ?? '',
    guardian_relation: props.user.athleteProfile?.guardian_relation ?? '',
});

const coachForm = useForm({
    status: props.user.coachProfile?.status ?? 'active',
    specialization: props.user.coachProfile?.specialization ?? '',
    bio: props.user.coachProfile?.bio ?? '',
    nik: props.user.coachProfile?.nik ?? '',
});

function cancelAccountEdit() {
    isEditingAccount.value = false;
    accountForm.reset();
}

function cancelProfileEdit() {
    isEditingProfile.value = false;
    profileForm.reset();
    clearSelectedImage();
}

function cancelAthleteEdit() {
    isEditingAthlete.value = false;
    athleteForm.reset();
}

function cancelCoachEdit() {
    isEditingCoach.value = false;
    coachForm.reset();
}

function clearSaveError() {
    saveError.value = null;
}

function showSaveError(section: string, errors: Record<string, string>) {
    const fields = Array.from(new Set(Object.values(errors).filter(Boolean)));

    saveError.value = {
        title: `${section} could not be saved`,
        message:
            fields.length > 0
                ? 'Review the highlighted fields and try again.'
                : 'The request failed. Please try again.',
        fields,
    };
}

function saveAccountChanges() {
    accountForm.patch(accountUpdateUrl.value, {
        preserveScroll: true,
        onSuccess: () => {
            isEditingAccount.value = false;
            clearSaveError();
        },
        onError: (errors) => showSaveError('Account details', errors),
    });
}

async function saveProfileChanges() {
    if (selectedImage.value && !profileForm.profile_picture) {
        await applyCrop();
        if (!profileForm.profile_picture) return;
    }

    profileForm.post(profileUpdateUrl.value, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            isEditingProfile.value = false;
            profileForm.reset();
            clearSelectedImage();
            clearSaveError();
        },
        onError: (errors) => showSaveError('Profile details', errors),
    });
}

function saveAthleteChanges() {
    if (!canEditRoleProfiles.value) return;

    athleteForm.put(athleteProfileUpdateUrl.value, {
        preserveScroll: true,
        onSuccess: () => {
            isEditingAthlete.value = false;
            clearSaveError();
        },
        onError: (errors) => showSaveError('Athlete details', errors),
    });
}

function saveCoachChanges() {
    if (!canEditRoleProfiles.value) return;

    coachForm.put(coachProfileUpdateUrl.value, {
        preserveScroll: true,
        onSuccess: () => {
            isEditingCoach.value = false;
            clearSaveError();
        },
        onError: (errors) => showSaveError('Coach details', errors),
    });
}

function editDisplayedProfilePicture() {
    editCurrentProfilePicture(props.user.profilePictureUrl);
}
</script>

<template>
    <Head :title="`${user.name} - Profile`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <component :is="pageShell" :class="pageShellClass">
            <div :key="$page.url" :class="pageContentClass">
                <section class="overflow-hidden rounded-2xl border bg-card shadow-xs">
                    <div
                        class="border-b border-border/60 bg-gradient-to-r from-primary/12 via-primary/5 to-transparent px-5 py-6 sm:px-6"
                    >
                        <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
                            <div class="shrink-0">
                                <img
                                    v-if="user.profilePictureUrl"
                                    :src="user.profilePictureUrl"
                                    :alt="user.name"
                                    class="aspect-[3/4] w-24 rounded-xl border border-border/80 object-cover shadow-sm ring-2 ring-background sm:w-28"
                                />
                                <div
                                    v-else
                                    class="flex aspect-[3/4] w-24 items-center justify-center rounded-xl border border-border/80 bg-muted text-2xl font-semibold text-foreground shadow-sm ring-2 ring-background sm:w-28"
                                >
                                    {{ initials }}
                                </div>
                            </div>

                            <div class="min-w-0 flex-1 space-y-2.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        v-for="role in user.roles"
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
                                        v-if="isAthlete && user.athleteProfile?.geup"
                                        class="inline-flex items-center gap-1 rounded-full border border-border bg-background/80 px-2.5 py-0.5 text-xs font-medium text-foreground"
                                    >
                                        <Award class="size-3 text-primary" />
                                        {{ beltLabel }}
                                    </span>
                                </div>

                                <div>
                                    <h1 class="text-2xl font-bold tracking-tight break-words sm:text-3xl">
                                        {{ user.name }}
                                    </h1>
                                    <p
                                        v-if="user.bio"
                                        class="mt-1 line-clamp-2 max-w-2xl text-sm leading-relaxed text-muted-foreground"
                                    >
                                        {{ user.bio }}
                                    </p>
                                </div>

                                <div
                                    class="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-sm text-muted-foreground"
                                >
                                    <span class="inline-flex min-w-0 items-center gap-1.5">
                                        <Mail class="size-4 shrink-0 text-muted-foreground/80" />
                                        <span class="break-all">{{ user.email }}</span>
                                    </span>
                                    <span v-if="user.phone" class="inline-flex items-center gap-1.5">
                                        <Phone class="size-4 shrink-0 text-muted-foreground/80" />
                                        {{ user.phone }}
                                    </span>
                                    <span v-if="user.bday" class="inline-flex items-center gap-1.5">
                                        <Calendar class="size-4 shrink-0 text-muted-foreground/80" />
                                        {{ user.bday }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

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
                                    {{ user.athleteProfile?.height_cm ? `${user.athleteProfile.height_cm} cm` : '-' }}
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
                                    {{ user.athleteProfile?.weight_kg ? `${user.athleteProfile.weight_kg} kg` : '-' }}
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
                                    {{ user.athleteProfile?.branch?.branch_name ?? '-' }} ·
                                    {{ user.athleteProfile?.group?.group_name ?? '-' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                <ProfileSaveErrorAlert
                    v-if="saveError"
                    :title="saveError.title"
                    :message="saveError.message"
                    :fields="saveError.fields"
                    @clear="clearSaveError"
                />

                <div class="grid gap-6">
                    <div
                        v-if="props.canEditAccount && !hasRoleDetails"
                        class="rounded-xl border border-border/70 bg-card p-4 shadow-sm sm:p-5"
                    >
                        <ProfileRoleDetailsSection
                            title="Account Details"
                            description="Update basic account and contact information."
                            :can-edit="props.canEditAccount"
                            :editing="isEditingAccount"
                            :processing="accountForm.processing"
                            @edit="isEditingAccount = true"
                            @save="saveAccountChanges"
                            @cancel="cancelAccountEdit"
                        >
                            <div class="grid gap-3 md:grid-cols-2">
                                <FormInputField
                                    id="account-name"
                                    v-model="accountForm.name"
                                    label="Name"
                                    :disabled="!isEditingAccount"
                                    :error="accountForm.errors.name"
                                />
                                <FormInputField
                                    id="account-email"
                                    v-model="accountForm.email"
                                    label="Email"
                                    type="email"
                                    :disabled="!isEditingAccount"
                                    :error="accountForm.errors.email"
                                />
                            </div>
                            <div class="grid gap-3 md:grid-cols-3">
                                <FormSelectField
                                    id="account-gender"
                                    v-model="accountForm.gender"
                                    label="Gender"
                                    :disabled="!isEditingAccount"
                                    :options="genderOptions"
                                    :error="accountForm.errors.gender"
                                />
                                <FormInputField
                                    id="account-bday"
                                    v-model="accountForm.bday"
                                    label="Birth date"
                                    type="date"
                                    :disabled="!isEditingAccount"
                                    :error="accountForm.errors.bday"
                                />
                                <FormInputField
                                    id="account-phone"
                                    v-model="accountForm.phone"
                                    label="Phone"
                                    :disabled="!isEditingAccount"
                                    :error="accountForm.errors.phone"
                                />
                            </div>
                        </ProfileRoleDetailsSection>
                    </div>

                    <div
                        v-if="shouldShowMilestones"
                        class="rounded-xl border border-border/70 bg-card p-4 shadow-sm sm:p-5"
                    >
                        <div class="mb-4 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex min-w-0 items-center gap-4">
                                <div class="flex-shrink-0">
                                    <img
                                        v-if="user.profilePictureUrl"
                                        :src="user.profilePictureUrl"
                                        :alt="user.name"
                                        class="aspect-[3/4] w-20 rounded-md border border-border object-cover"
                                    />
                                    <div
                                        v-else
                                        class="flex aspect-[3/4] w-20 items-center justify-center rounded-md border border-border bg-muted text-2xl font-semibold text-muted-foreground"
                                    >
                                        {{ user.name.charAt(0).toUpperCase() }}
                                    </div>
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-lg font-semibold">{{ user.name }}</h3>
                                    <p class="truncate text-sm text-muted-foreground">{{ user.email }}</p>
                                    <p class="text-sm text-muted-foreground">Roles: {{ user.roles.join(', ') }}</p>
                                </div>
                            </div>
                            <Button
                                v-if="!isEditingProfile"
                                variant="outline"
                                size="sm"
                                class="w-full sm:w-auto"
                                @click="isEditingProfile = true"
                            >
                                Edit
                            </Button>
                        </div>

                        <form class="space-y-4" @submit.prevent="saveProfileChanges">
                            <div class="grid gap-2">
                                <label for="bio" class="text-sm font-medium">Bio</label>
                                <textarea
                                    id="bio"
                                    v-model="profileForm.bio"
                                    :disabled="!isEditingProfile"
                                    rows="3"
                                    class="rounded-lg border border-input bg-background px-3 py-2 text-sm disabled:cursor-not-allowed disabled:opacity-50"
                                />
                                <p v-if="profileForm.errors.bio" class="text-sm text-brand-coral">
                                    {{ profileForm.errors.bio }}
                                </p>
                            </div>
                            <div v-if="isEditingProfile" class="grid gap-2">
                                <label for="profile-picture" class="text-sm font-medium">Profile Picture</label>
                                <div class="flex flex-wrap gap-2">
                                    <input
                                        id="profile-picture"
                                        ref="profilePictureFileInput"
                                        type="file"
                                        accept="image/png,image/jpeg,image/webp"
                                        class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm sm:w-auto"
                                        @change="onProfilePictureChange"
                                    />
                                    <Button
                                        v-if="user.profilePictureUrl"
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        @click="editDisplayedProfilePicture"
                                    >
                                        Edit current picture
                                    </Button>
                                </div>

                                <p v-if="profilePictureError" class="text-sm text-destructive">
                                    {{ profilePictureError }}
                                </p>

                                <div v-if="selectedImage" class="mt-4 grid gap-3">
                                    <div class="overflow-hidden rounded-lg border border-border bg-muted">
                                        <Cropper
                                            ref="cropperRef"
                                            :src="selectedImage"
                                            :stencil-props="{ aspectRatio: 3 / 4 }"
                                            :canvas="{ width: profilePictureWidth, height: profilePictureHeight }"
                                            class="h-72 w-full sm:h-96"
                                            image-restriction="stencil"
                                            @change="markCropDirty"
                                            @ready="markCropperReady"
                                        />
                                    </div>

                                    <div class="flex flex-wrap gap-2">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            :disabled="!cropperReady"
                                            @click="zoomCrop(1.1)"
                                            >Zoom in</Button
                                        >
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            :disabled="!cropperReady"
                                            @click="zoomCrop(0.9)"
                                            >Zoom out</Button
                                        >
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            :disabled="!cropperReady"
                                            @click="rotateCrop"
                                            >Rotate</Button
                                        >
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            :disabled="!cropperReady"
                                            @click="resetCrop"
                                            >Reset</Button
                                        >
                                        <Button type="button" size="sm" :disabled="!cropperReady" @click="applyCrop"
                                            >Use 3x4 Crop</Button
                                        >
                                    </div>

                                    <p
                                        v-if="profilePictureReady"
                                        class="text-sm font-medium text-emerald-600 dark:text-emerald-400"
                                    >
                                        3x4 profile picture is ready to save.
                                    </p>
                                </div>
                            </div>
                            <div v-if="isEditingProfile" class="flex flex-col gap-2 sm:flex-row">
                                <Button
                                    type="submit"
                                    :disabled="profileForm.processing || (!!selectedImage && !cropperReady)"
                                    size="sm"
                                    class="w-full sm:w-auto"
                                >
                                    Save Changes
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="w-full sm:w-auto"
                                    @click="cancelProfileEdit"
                                >
                                    Cancel
                                </Button>
                            </div>
                        </form>
                    </div>

                    <div v-if="hasRoleDetails" class="rounded-xl border border-border/70 bg-card p-4 shadow-sm sm:p-5">
                        <h3 class="mb-4 flex items-center gap-2 text-lg font-semibold">
                            <ShieldCheck class="h-4 w-4 text-muted-foreground" />
                            Role Details
                        </h3>

                        <ProfileRoleDetailsSection
                            v-if="props.canEditAccount"
                            title="Account information"
                            description="Basic account and contact information shared by every role."
                            :can-edit="props.canEditAccount"
                            :editing="isEditingAccount"
                            :processing="accountForm.processing"
                            save-label="Save Account"
                            @edit="isEditingAccount = true"
                            @save="saveAccountChanges"
                            @cancel="cancelAccountEdit"
                        >
                            <div class="grid gap-3 md:grid-cols-2">
                                <FormInputField
                                    id="role-account-name"
                                    v-model="accountForm.name"
                                    label="Name"
                                    :disabled="!isEditingAccount"
                                    :error="accountForm.errors.name"
                                />
                                <FormInputField
                                    id="role-account-email"
                                    v-model="accountForm.email"
                                    label="Email"
                                    type="email"
                                    :disabled="!isEditingAccount"
                                    :error="accountForm.errors.email"
                                />
                            </div>
                            <div class="grid gap-3 md:grid-cols-3">
                                <FormSelectField
                                    id="role-account-gender"
                                    v-model="accountForm.gender"
                                    label="Gender"
                                    :disabled="!isEditingAccount"
                                    :options="genderOptions"
                                    :error="accountForm.errors.gender"
                                />
                                <FormInputField
                                    id="role-account-bday"
                                    v-model="accountForm.bday"
                                    label="Birth date"
                                    type="date"
                                    :disabled="!isEditingAccount"
                                    :error="accountForm.errors.bday"
                                />
                                <FormInputField
                                    id="role-account-phone"
                                    v-model="accountForm.phone"
                                    label="Phone"
                                    :disabled="!isEditingAccount"
                                    :error="accountForm.errors.phone"
                                />
                            </div>
                        </ProfileRoleDetailsSection>

                        <ProfileRoleDetailsSection
                            v-if="isAthlete"
                            title="Athlete profile"
                            description="Training, membership, and identity information."
                            :can-edit="canEditRoleProfiles"
                            :editing="isEditingAthlete"
                            :processing="athleteForm.processing"
                            :divided="props.canEditAccount"
                            save-label="Save Athlete Profile"
                            @edit="isEditingAthlete = true"
                            @save="saveAthleteChanges"
                            @cancel="cancelAthleteEdit"
                        >
                            <div class="grid gap-2 md:grid-cols-3">
                                <FormInputField
                                    id="height"
                                    v-model="athleteForm.height_cm"
                                    label="Height (cm)"
                                    type="number"
                                    :disabled="!isEditingAthlete"
                                    :error="athleteForm.errors.height_cm"
                                />
                                <FormInputField
                                    id="weight"
                                    v-model="athleteForm.weight_kg"
                                    label="Weight (kg)"
                                    type="number"
                                    :disabled="!isEditingAthlete"
                                    :error="athleteForm.errors.weight_kg"
                                />
                                <FormSelectField
                                    id="geup"
                                    v-model="athleteForm.geup"
                                    label="Geup"
                                    :disabled="!isEditingAthlete"
                                    :options="geupOptions"
                                />
                            </div>
                            <div class="grid gap-2 md:grid-cols-2">
                                <FormSelectField
                                    id="athlete-branch"
                                    v-model="athleteForm.branch_id"
                                    label="Branch"
                                    :disabled="!isEditingAthlete"
                                    :options="props.branches"
                                    :error="athleteForm.errors.branch_id"
                                />
                                <FormSelectField
                                    id="athlete-group"
                                    v-model="athleteForm.group_id"
                                    label="Group"
                                    :disabled="!isEditingAthlete"
                                    :options="props.groups"
                                    :error="athleteForm.errors.group_id"
                                />
                            </div>
                            <div class="grid gap-2 md:grid-cols-2">
                                <FormInputField
                                    id="nik"
                                    v-model="athleteForm.nik"
                                    label="NIK"
                                    :disabled="!isEditingAthlete"
                                    :error="athleteForm.errors.nik"
                                    :help="
                                        !athleteForm.nik && user.athleteProfile?.nikHash
                                            ? 'Stored securely. Re-enter once if you need to view or update it.'
                                            : undefined
                                    "
                                />
                                <FormInputField
                                    id="bpjs"
                                    v-model="athleteForm.bpjs"
                                    label="BPJS"
                                    :disabled="!isEditingAthlete"
                                    :error="athleteForm.errors.bpjs"
                                    :help="
                                        !athleteForm.bpjs && user.athleteProfile?.bpjsHash
                                            ? 'Stored securely. Re-enter once if you need to view or update it.'
                                            : undefined
                                    "
                                />
                            </div>
                            <FormInputField
                                id="alamat"
                                v-model="athleteForm.alamat"
                                label="Address"
                                :disabled="!isEditingAthlete"
                                :error="athleteForm.errors.alamat"
                            />
                            <div class="grid gap-2 md:grid-cols-3">
                                <FormInputField
                                    id="guardian-name"
                                    v-model="athleteForm.guardian_name"
                                    label="Guardian / Parent Name"
                                    :disabled="!isEditingAthlete"
                                    :error="athleteForm.errors.guardian_name"
                                />
                                <FormInputField
                                    id="guardian-phone"
                                    v-model="athleteForm.guardian_phone"
                                    label="Guardian Phone (WhatsApp)"
                                    type="tel"
                                    :disabled="!isEditingAthlete"
                                    :error="athleteForm.errors.guardian_phone"
                                />
                                <FormSelectField
                                    id="guardian-relation"
                                    v-model="athleteForm.guardian_relation"
                                    label="Guardian Relation"
                                    :disabled="!isEditingAthlete"
                                    :options="guardianRelationOptions"
                                    :error="athleteForm.errors.guardian_relation"
                                />
                            </div>
                        </ProfileRoleDetailsSection>

                        <ProfileRoleDetailsSection
                            v-if="isCoach"
                            title="Coach profile"
                            description="Coaching status, specialization, and biography."
                            :can-edit="canEditRoleProfiles"
                            :editing="isEditingCoach"
                            :processing="coachForm.processing"
                            :divided="props.canEditAccount || isAthlete"
                            @edit="isEditingCoach = true"
                            @save="saveCoachChanges"
                            @cancel="cancelCoachEdit"
                        >
                            <FormSelectField
                                id="coach-status"
                                v-model="coachForm.status"
                                label="Status"
                                :disabled="!isEditingCoach"
                                :options="coachStatusOptions"
                            />
                            <FormInputField
                                id="specialization"
                                v-model="coachForm.specialization"
                                label="Specialization"
                                :disabled="!isEditingCoach"
                                :error="coachForm.errors.specialization"
                            />
                            <FormInputField
                                id="coach-nik"
                                v-model="coachForm.nik"
                                label="NIK (Nomor Induk Kependudukan)"
                                placeholder="16-digit NIK"
                                :disabled="!isEditingCoach"
                                :error="coachForm.errors.nik"
                            />
                            <div class="grid gap-2">
                                <label for="coach-bio" class="text-sm font-medium">Coach Bio</label>
                                <textarea
                                    id="coach-bio"
                                    v-model="coachForm.bio"
                                    :disabled="!isEditingCoach"
                                    rows="3"
                                    class="rounded-lg border border-input bg-background px-3 py-2 text-sm disabled:cursor-not-allowed disabled:opacity-50"
                                />
                                <p v-if="coachForm.errors.bio" class="text-sm text-brand-coral">
                                    {{ coachForm.errors.bio }}
                                </p>
                            </div>
                        </ProfileRoleDetailsSection>
                    </div>
                </div>

                <ProfileCertificationsSection
                    v-if="shouldShowMilestones"
                    :certifications="user.certifications"
                    :can-manage="canManageMilestones"
                    :store-url="certificationStoreUrl"
                    :update-url="certificationUpdateUrl"
                />

                <ProfileAchievementsSection
                    v-if="shouldShowMilestones"
                    :achievements="user.achievements"
                    :can-manage="canManageMilestones"
                    :store-url="achievementStoreUrl"
                    :update-url="achievementUpdateUrl"
                />
            </div>
        </component>
    </AppLayout>
</template>
