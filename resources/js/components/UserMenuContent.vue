<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { LogOut, Settings, Globe, Monitor, Moon, Sun } from '@lucide/vue';
import {
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuSub,
    DropdownMenuSubContent,
    DropdownMenuSubTrigger,
    DropdownMenuPortal,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
} from '@/components/ui/dropdown-menu';
import UserInfo from '@/components/UserInfo.vue';

import { useAppearance } from '@/composables/useAppearance';
import { useI18n } from '@/composables/useI18n';
import { logout } from '@/routes';
import type { Props } from './UserMenuContent.types';

const { t } = useI18n();
const { appearance, updateAppearance } = useAppearance();

const setAppearance = (value: unknown) => {
    if (value === 'light' || value === 'dark' || value === 'system') {
        updateAppearance(value);
    }
};

const handleLogout = () => {
    router.flushAll();
};

defineProps<Props>();
</script>

<template>
    <DropdownMenuLabel class="p-0 font-normal">
        <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
            <UserInfo :user="user" :show-email="true" />
        </div>
    </DropdownMenuLabel>

    <DropdownMenuSeparator />

    <DropdownMenuSub>
        <DropdownMenuSubTrigger class="cursor-pointer">
            <Globe class="mr-2 h-4 w-4" />
            {{ t('Bahasa / Language') }}
        </DropdownMenuSubTrigger>
        <DropdownMenuPortal>
            <DropdownMenuSubContent>
                <DropdownMenuItem as="a" href="/locale/id" class="cursor-pointer">
                    {{ t('Indonesia') }}
                </DropdownMenuItem>
                <DropdownMenuItem as="a" href="/locale/en" class="cursor-pointer">
                    {{ t('English') }}
                </DropdownMenuItem>
            </DropdownMenuSubContent>
        </DropdownMenuPortal>
    </DropdownMenuSub>

    <DropdownMenuSub>
        <DropdownMenuSubTrigger class="cursor-pointer">
            <Sun v-if="appearance === 'light'" class="mr-2 h-4 w-4" />
            <Moon v-else-if="appearance === 'dark'" class="mr-2 h-4 w-4" />
            <Monitor v-else class="mr-2 h-4 w-4" />
            {{ t('Tema') }}
        </DropdownMenuSubTrigger>
        <DropdownMenuPortal>
            <DropdownMenuSubContent>
                <DropdownMenuRadioGroup :model-value="appearance" @update:model-value="setAppearance">
                    <DropdownMenuRadioItem value="light" class="cursor-pointer">
                        <Sun class="mr-2 h-4 w-4" />{{ t('Light') }}
                    </DropdownMenuRadioItem>
                    <DropdownMenuRadioItem value="dark" class="cursor-pointer">
                        <Moon class="mr-2 h-4 w-4" />{{ t('Dark') }}
                    </DropdownMenuRadioItem>
                    <DropdownMenuRadioItem value="system" class="cursor-pointer">
                        <Monitor class="mr-2 h-4 w-4" />{{ t('System') }}
                    </DropdownMenuRadioItem>
                </DropdownMenuRadioGroup>
            </DropdownMenuSubContent>
        </DropdownMenuPortal>
    </DropdownMenuSub>

    <DropdownMenuSeparator />
    <DropdownMenuGroup>
        <DropdownMenuItem :as-child="true">
            <Link class="block w-full cursor-pointer" href="/settings" prefetch>
                <Settings class="mr-2 h-4 w-4" />
                {{ t('Pengaturan') }}
            </Link>
        </DropdownMenuItem>
    </DropdownMenuGroup>
    <DropdownMenuSeparator />
    <DropdownMenuItem :as-child="true">
        <Link
            class="block w-full cursor-pointer"
            :href="logout()"
            @click="handleLogout"
            as="button"
            data-test="logout-button"
        >
            <LogOut class="mr-2 h-4 w-4" />
            {{ t('Keluar') }}
        </Link>
    </DropdownMenuItem>
</template>
