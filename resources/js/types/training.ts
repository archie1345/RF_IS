export type SelectOption = { value: number | string; label: string };

export type LocationRecord = {
    id: string;
    uuid: string;
    name: string;
    location?: string | null;
    address?: string | null;
    city?: string | null;
    province?: string | null;
    latitude?: string | number | null;
    longitude?: string | number | null;
    google_maps_url?: string | null;
    attendance_radius_meters: number;
    timezone?: string | null;
    is_active: boolean;
    groups_count: number;
    athletes_count: number;
};

export type ClassAthleteRecord = {
    id: string | number;
    name: string;
    geup?: string | null;
    branch?: string | null;
    training_group?: string | null;
};

export type ClassSessionRecord = {
    id: string;
    title: string;
    date: string;
    time: string;
    branch?: string | null;
    coach?: string | null;
    status: string;
    is_archived: boolean;
    attendance_url?: string | null;
};

export type ClassScheduleMode = 'weekly' | 'one_day';

export type ClassWeeklySlot = {
    id?: number | string | null;
    uuid?: string;
    day_of_week: number;
    day_label?: string;
    start_time: string;
    end_time: string;
    is_active?: boolean;
};

export type TrainingHolidayRecord = {
    id: number | string;
    uuid: string;
    holiday_date: string;
    name: string;
    notes?: string | null;
    branch_id?: number | null;
    branch: string;
};

export type ClassRecord = {
    id: string;
    uuid: string;
    name: string;
    training_group_id?: number | string | null;
    training_group?: string | null;
    class_type: string;
    schedule_mode?: ClassScheduleMode;
    single_session_date?: string | null;
    branch_id?: number | null;
    branch: string;
    coach_id?: string | null;
    coach_ids?: Array<string | number>;
    coach: string;
    coaches?: string[];
    dedicated_athlete_ids?: Array<string | number>;
    dedicated_athlete?: string | null;
    day_of_week?: number | null;
    day_label: string;
    start_time: string;
    end_time: string;
    weekly_schedules?: ClassWeeklySlot[];
    min_belt?: string | null;
    min_belt_label?: string | null;
    description?: string | null;
    athletes_count: number;
    athletes?: ClassAthleteRecord[];
    sessions?: ClassSessionRecord[];
    sessions_count?: number;
    active_sessions_count?: number;
    archived_sessions_count?: number;
    is_active: boolean;
    is_archived?: boolean;
    weekly_schedule_id?: number | null;
    weekly_schedule_status: string;
};

export type WeeklySchedule = {
    id: string;
    title: string;
    branch_id?: number | null;
    branch?: string | null;
    group_id?: number | null;
    group?: string | null;
    training_group_id?: number | string | null;
    training_group?: string | null;
    dedicated_athlete_id?: number | string | null;
    dedicated_athlete?: string | null;
    /** Athlete names shown for private or dedicated schedules. */
    athletes?: string | null;
    /** Linked child names whose parent can view this schedule. */
    child?: string | null;
    session_type?: string | null;
    coach_id?: string | null;
    coach_ids?: Array<string | number>;
    coach?: string | null;
    coaches?: string[];
    day_of_week: number;
    day_label?: string | null;
    start_time?: string | null;
    end_time?: string | null;
    location?: string | null;
    latitude?: string | number | null;
    longitude?: string | number | null;
    google_maps_url?: string | null;
    min_belt?: string | null;
    min_belt_label?: string | null;
    is_active?: boolean;
    generated_sessions_count?: number;
    can_manage?: boolean;
    class_type?: string | null;
    athletes_count?: number | null;
};

export type WeeklyScheduleCard = Omit<
    WeeklySchedule,
    'branch_id' | 'group_id' | 'coach_id' | 'generated_sessions_count'
>;
