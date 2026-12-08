export type AttendanceReportPeriod = {
    from: string;
    to: string;
    month: string;
    label: string;
    exportUrl: string;
};

export type AttendanceReportSessionBrief = {
    date: string;
    title: string;
};

export type AttendanceReportTimelineItem = {
    id: string;
    date: string;
    session: string;
    time: string;
    status: string;
    status_code: string;
    notes?: string | null;
    location_warning?: boolean;
};

export type AttendanceReportRowDetail = {
    branch?: string;
    group?: string;
    specialization?: string;
    total: number;
    present?: number;
    late?: number;
    excused?: number;
    sick?: number;
    absent?: number;
    teach?: number;
    not_teach?: number;
    rate: number;
    absent_sessions?: AttendanceReportSessionBrief[];
    absent_more_count?: number;
    missed_sessions?: AttendanceReportSessionBrief[];
    missed_more_count?: number;
    records: AttendanceReportTimelineItem[];
};

export type AdminWeeklySession = { title: string; time: string; location: string; date?: string };

export type AdminFeatureWeeklySchedule = {
    id: string;
    title: string;
    branch: string;
    group: string;
    coach: string;
    day_of_week: number;
    time: string;
    location: string;
    is_active: boolean;
};

export type AdminFeatureSelectOption = { value: string | number; label: string };

export type BillingSettings = {
    invoice_day: number;
    invoice_time: string;
    default_amount: string;
    is_active: boolean;
};

export type ManagedLocation = {
    id: string;
    name: string;
    location?: string | null;
    address?: string | null;
    city?: string | null;
    province?: string | null;
    latitude?: string | number | null;
    longitude?: string | number | null;
    attendance_radius_meters: number;
    timezone?: string | null;
    is_active: boolean;
    groups_count?: number;
};

export type ManagedClass = {
    id: string;
    name: string;
    class_type: string;
    coach_id?: string | null;
    coach: string;
    branch_id?: number | string | null;
    branch: string;
    day_of_week: number;
    schedule: string;
    time: string;
    start_time: string;
    end_time: string;
    athletes_count: number;
    min_belt?: string | null;
    description?: string | null;
    is_active: boolean;
};
