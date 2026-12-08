export type AttendanceScanFlash = {
    status?: string;
    recorded_status?: string;
    location_warning?: boolean;
    distance_meters?: number | null;
    location_status?: string | null;
    message?: string;
};

export type PagePropsWithAttendanceScan = {
    flash?: {
        attendanceScan?: AttendanceScanFlash;
    };
    errors?: Record<string, string>;
};
