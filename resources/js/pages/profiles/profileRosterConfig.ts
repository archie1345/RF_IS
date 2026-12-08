import type { TableColumn } from '@/types/resource-table';

export const athleteRosterBaseColumns: TableColumn[] = [
    { key: 'member_number', label: 'Nomor Anggota', mobileVisible: true },
    { key: 'athlete', label: 'Atlet', mobileVisible: true },
    { key: 'account_email', label: 'Email' },
    { key: 'branch', label: 'Lokasi' },
    { key: 'group', label: 'Kelas' },
];

export const athleteRosterTrailingColumns: TableColumn[] = [
    { key: 'joined_at', label: 'Tanggal Bergabung' },
    { key: 'geup', label: 'Geup' },
    { key: 'status', label: 'Status', mobileVisible: true },
];

export const coachRosterColumns: TableColumn[] = [
    { key: 'name', label: 'Name', mobileVisible: true },
    { key: 'email', label: 'Email' },
    { key: 'status', label: 'Status', mobileVisible: true },
    { key: 'specialization', label: 'Specialization' },
];

export const geupOptions = [
    'GEUP_10',
    'GEUP_9',
    'GEUP_8',
    'GEUP_7',
    'GEUP_6',
    'GEUP_5',
    'GEUP_4',
    'GEUP_3',
    'GEUP_2',
    'GEUP_1',
    'DAN',
];

export const genderOptions = [
    { value: 'MALE', label: 'Male' },
    { value: 'FEMALE', label: 'Female' },
];
