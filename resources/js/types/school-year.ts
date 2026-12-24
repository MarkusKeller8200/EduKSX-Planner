export type SchoolYearDates = {
    starts_on: string | null;
    ends_on: string | null;
    changeover_on: string | null;
    first_semester_ends_on: string | null;
    second_semester_starts_on: string | null;
    second_trimester_starts_on: string | null;
    third_trimester_starts_on: string | null;
};

export type Holiday = {
    id: string | null;
    name: string;
    holiday_type: string;
    anchor: string | null;
    valid_from: string | null;
    valid_until: string | null;
};

export type SchoolYearData = SchoolYearDates & {
    name: string;
    holidays: Holiday[];
};
