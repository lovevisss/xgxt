<script setup>
import { computed, inject } from 'vue';
import {
    ChartNoAxesCombined,
    CircleUserRound,
    Venus,
    Mars,
    BookOpen,
    ChartColumn,
    Medal,
    BookMarked,
    Bookmark,
    Siren,
    Trophy,
    Landmark,
    CalendarDays,
    Activity,
    BadgeCheck,
    UserX,
    Users,
    FileWarning,
    GraduationCap,
    ShieldAlert,
    LogOut,
} from '@lucide/vue';
import ProfileTable from './ProfileTable.vue';
import { formatDateTime } from '../utils/dateTime';

const props = defineProps({ data: Object, families: Array, details: Boolean });
const emit = defineEmits(['toggle']);
const workspace = inject('workspace', {});
const d = props.data;
const student = d.student;
const staff = !d.selfView;
const rank = d.academicYearAverages[0] || {};
const fields = computed(() => [
    ['学号', student.xgh],
    ['学院', student.dwmc],
    ['专业', d.dormitory?.zy],
    ['班级', student.bjmc],
    ['宿舍', d.dormitory?.ssh],
    ['当前状态', { current: '在读', graduated: '已毕业' }[student.student_category]],
    ['籍贯', student.jg],
    ['证件号码', student.masked_id || (student.sfzjh && '**************' + student.sfzjh.slice(-4))],
    ['联系电话', student.yddh],
    ...(props.families.length
        ? props.families.map((f) => [f.relationship || f.specific_relationship || '家长电话', f.phone])
        : [['家长电话', null]]),
]);
const metrics = [
    [ChartColumn, '近一学年班级排名', rank.class_rank, rank.class_size && '/ ' + rank.class_size, '#1673fd'],
    [Medal, '近一学年专业排名', rank.major_rank, rank.major_size && '/ ' + rank.major_size, '#12babc'],
    [BookMarked, '已修学分', d.gradesBySemester.length ? d.earnedCreditsTotal : null, '学分', '#2caef4'],
    [Bookmark, '累计挂科', null, null, '#f3a328'],
];
const awards = [...d.awards, ...d.technologyCompetitionAwards].map((a) => [
    a.award_name,
    a.awarded_at?.slice(0, 7) || a.annual_year,
    a.level || a.grade,
]);
const roommates = d.roommates.map((m) => [m.xm, m.xy, m.zy, m.bj, ...(staff ? [m.xh, m.yddh] : [])]);
const passes = d.recentPasses.map((p) => [
    formatDateTime(p.smsj),
    p.smdd,
    { in: '进校', out: '出校' }[p.crlx] || p.crlx,
]);
function changeSchedule(name, value) {
    const url = new URL(location.href);
    url.hash = '';
    url.searchParams.set(name, value);
    if (name === 'xnxq') url.searchParams.delete('week');
    sessionStorage.setItem('students.profile.schedule.scrollY', String(window.scrollY));
    location.assign(url);
}
function toggle(value) {
    history.replaceState(null, '', location.pathname + location.search + (value ? '#details' : ''));
    emit('toggle', value);
}
const colors = ['#ffe5df', '#e5f4e8', '#dfedff', '#eae7ff', '#d9f7f6', '#fff2cf'];
const courses = d.weeklySchedule.filter((c) => c.weekday >= 1 && c.weekday <= 7 && c.period_start > 0);
const unscheduled = d.weeklySchedule.filter((c) => !courses.includes(c));
const days = ['周一', '周二', '周三', '周四', '周五', '周六', '周日'].slice(
    0,
    Math.max(5, ...courses.map((c) => c.weekday)),
);
const periods = Math.max(10, ...courses.map((c) => Number(c.period_end || c.period_start) || 0));
const names = [...new Set(courses.map((c) => c.course_name))];
// Merge adjacent periods only while their complete set of classes matches.
const grid = Array.from({ length: periods }, () => []);
days.forEach((_, index) => {
    let previous;
    grid.forEach((row, i) => {
        const active = courses.filter(
            (c) =>
                Number(c.weekday) === index + 1 &&
                c.period_start &&
                c.period_start <= i + 1 &&
                (c.period_end || c.period_start) >= i + 1,
        );
        if (
            active.length &&
            previous?.active.length === active.length &&
            active.every((c, j) => c === previous.active[j])
        ) {
            previous.span++;
        } else {
            previous = { active, span: 1, day: index };
            row.push(previous);
        }
    });
});
</script>
<template>
    <div class="profile-center" :class="{ staff }">
        <header>
            <strong>
                <ChartNoAxesCombined />
                个人数据中心
            </strong>
            <button :class="{ chosen: !details }" @click="toggle(false)">学生一张表</button>
            <button v-if="staff" :class="{ chosen: details }" @click="toggle(true)">数据详情</button>
            <span>
                <CircleUserRound />
                {{ staff ? workspace.user?.name || '教师' : student.xm }}
            </span>
            <a v-if="staff" :href="student.student_category === 'graduated' ? '/graduates' : '/students'">返回列表</a>
            <a v-if="workspace.user?.role" href="/auth/cas/logout?returnUrl=/" aria-label="退出登录"><LogOut /></a>
        </header>
        <main v-if="!details">
            <aside>
                <div class="photo" role="img" aria-label="暂无证件照">
                    <svg viewBox="0 0 140 158">
                        <circle cx="70" cy="54" r="35" fill="#f6faff" />
                        <path d="M4 165Q9 98 70 98T136 165" fill="#f6faff" />
                    </svg>
                </div>
                <h3>
                    {{ student.xm }}
                    <Venus v-if="student.xbm == '2'" />
                    <Mars v-else-if="student.xbm == '1'" style="color: #126df5" />
                </h3>
                <strong>基础信息</strong>
                <dl>
                    <div v-for="([label, value], i) in fields" :key="i">
                        <dt>{{ label }}</dt>
                        <dd>{{ value || '暂无数据' }}</dd>
                    </div>
                </dl>
            </aside>
            <article>
                <section class="academic">
                    <h2>
                        <BookOpen />
                        学业水平
                        <small>{{ rank.academic_year }}</small>
                    </h2>
                    <div class="metrics">
                        <div
                            v-for="[icon, label, value, unit, color] in metrics"
                            :key="label"
                            class="metric"
                            :style="{ '--c': color }"
                        >
                            <component :is="icon" />
                            <div>
                                {{ label }}
                                <b :class="{ empty: value == null }">
                                    {{ value ?? '暂无数据' }}
                                    <small v-if="value != null">{{ unit }}</small>
                                </b>
                            </div>
                        </div>
                    </div>
                    <details v-if="!staff">
                        <summary>学期成绩</summary>
                        <div v-if="!d.gradesBySemester.length">暂无数据</div>
                        <template v-for="term in d.gradesBySemester" :key="term.semester">
                            <h4>{{ term.semester_label }}</h4>
                            <ProfileTable
                                labels="课程 成绩 绩点 学分"
                                :rows="term.items.map((g) => [g.kcmc, g.cj, g.jd, g.xf])"
                            />
                        </template>
                    </details>
                </section>
                <section v-if="staff">
                    <h2>
                        <Siren />
                        学业预警情况
                    </h2>
                    <ProfileTable labels="学年 预警类型 开始日期" />
                </section>
                <section class="awards">
                    <h2>
                        <Trophy />
                        奖项信息
                    </h2>
                    <ProfileTable labels="奖项名称 年月 类型" :rows="awards" />
                </section>
                <section>
                    <h2>
                        <Landmark />
                        校园轨迹
                        <small>近半年</small>
                    </h2>
                    <div class="stats">
                        <div v-for="label in ['校园进出', '图书馆进出', '体育馆进出', '校园跑公里数']" :key="label">
                            {{ label }}
                            <b><small>暂无数据</small></b>
                        </div>
                    </div>
                    <details>
                        <summary>近期刷码记录</summary>
                        <ProfileTable labels="时间 地点 方向" :rows="passes" />
                    </details>
                </section>
                <section class="schedule">
                    <h2>
                        <CalendarDays />
                        课程表
                        <template v-if="d.semesterOptions.length">
                            <select
                                aria-label="学期"
                                :value="d.selectedSemester"
                                @change="changeSchedule('xnxq', $event.target.value)"
                            >
                                <option v-for="term in d.semesterOptions" :key="term.value" :value="term.value">
                                    {{ term.label }}
                                </option>
                            </select>
                            <select
                                aria-label="周次"
                                :value="d.selectedWeek"
                                @change="changeSchedule('week', $event.target.value)"
                            >
                                <option v-for="n in d.maxWeek - d.minWeek + 1" :key="n" :value="n + d.minWeek - 1">
                                    第{{ n + d.minWeek - 1 }}周
                                </option>
                            </select>
                        </template>
                    </h2>
                    <div class="scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th>节次</th>
                                    <th v-for="day in days" :key="day">{{ day }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="!d.weeklySchedule.length">
                                    <td class="none" :colspan="days.length + 1">暂无数据</td>
                                </tr>
                                <template v-else>
                                    <tr v-for="(row, i) in grid" :key="i">
                                        <td>{{ i + 1 }}</td>
                                        <td
                                            v-for="slot in row"
                                            :key="slot.day"
                                            :rowspan="slot.span"
                                            :style="{
                                                background:
                                                    colors[
                                                        names.indexOf(slot.active[0]?.course_name) % colors.length
                                                    ],
                                            }"
                                        >
                                            <div v-for="(c, j) in slot.active" :key="j" :title="c.teacher_name">
                                                {{ c.course_name }}
                                                <small>{{ c.location }}</small>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    <p v-for="(c, i) in unscheduled" :key="i">
                        {{ c.course_name }} · {{ c.raw_schedule || '时间待定' }}
                    </p>
                </section>
                <section>
                    <h2>
                        <Activity />
                        体测成绩
                    </h2>
                    <ProfileTable
                        labels="学年 成绩 备注"
                        :rows="d.physicalTests.map((t) => [t.academic_year, t.score, t.remark])"
                    />
                </section>
                <section>
                    <h2>
                        <BadgeCheck />
                        任职情况
                    </h2>
                    <ProfileTable
                        labels="学年 职务 干部考核"
                        :rows="d.cadreAssessments.map((t) => [t.academic_year, t.position, t.grade ?? t.total_score])"
                    />
                </section>
                <section>
                    <h2>
                        <UserX />
                        违规信息
                    </h2>
                    <ProfileTable labels="学期 违规类型 事由" />
                </section>
                <section class="roommates">
                    <h2>
                        <Users />
                        室友信息
                    </h2>
                    <ProfileTable
                        :labels="staff ? '姓名 学院 专业 班级 学号 联系方式' : '姓名 学院 专业 班级'"
                        :rows="roommates"
                    />
                </section>
                <section>
                    <h2>
                        <FileWarning />
                        违纪信息
                    </h2>
                    <ProfileTable
                        labels="年度 事由 处分日期"
                        :rows="d.punishments.map((p) => [p.annual_year, p.reason, p.punished_at?.slice(0, 10)])"
                    />
                </section>
                <section class="extra">
                    <h2>
                        <GraduationCap />
                        第二课堂
                    </h2>
                    <ProfileTable labels="类型 合格学分 当前学分" />
                </section>
                <section v-if="staff" class="wide">
                    <h2>
                        <ShieldAlert />
                        异常监测与预警分析
                    </h2>
                    <ProfileTable
                        labels="最近刷码 监测状态 排除原因"
                        :rows="[
                            [
                                formatDateTime(student.last_smsj),
                                { lost: '失联', normal: '正常', excluded: '已排除' }[student.status] ||
                                    student.status,
                                student.exclude_reason,
                            ],
                        ]"
                    />
                </section>
            </article>
        </main>
    </div>
</template>

<style>
.profile-center {
    margin: 0;
    font:
        14px 'Microsoft YaHei',
        sans-serif;
    background: #f3f6fa;
    color: #182944;
    --blue: #126df5;
    header,
    h2,
    .metric,
    aside h3,
    button {
        display: flex;
        align-items: center;
    }
    button,
    select {
        cursor: pointer;
        font: inherit;
        border: 0;
        background: transparent;
        color: inherit;
        padding: 5px 12px;
        border-radius: 5px;
    }
    header {
        background: var(--blue);
        color: white;
        gap: 32px;
        padding: 0 24px;
        height: 58px;
    }
    header strong {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 20px;
    }
    header button.chosen {
        line-height: 54px;
        border-bottom: 3px solid white;
        font-size: 16px;
    }
    header span {
        margin-left: auto;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    svg {
        width: 19px;
        height: 19px;
        flex: none;
    }
    header strong svg {
        width: 30px;
        height: 30px;
    }
    main {
        display: grid;
        grid-template-columns: clamp(225px, 16vw, 300px) 1fr;
    }
    aside,
    section {
        background: white;
        padding: 16px;
        min-width: 0;
    }
    aside {
        text-align: center;
        padding: 24px 16px;
    }
    .photo {
        background: linear-gradient(#d8ebff, #afcff4);
        width: 140px;
        margin: auto;
        aspect-ratio: 3/4;
        display: grid;
        align-items: end;
        overflow: hidden;
    }
    .photo svg {
        width: 100%;
        height: auto;
    }
    h3 {
        justify-content: center;
        gap: 6px;
        font-size: 19px;
        margin: 16px 0;
    }
    h3 svg {
        color: #eb5382;
    }
    aside strong {
        color: var(--blue);
        padding: 10px;
        display: inline-block;
        border-bottom: 2px solid;
    }
    dl {
        margin: 0;
        border-top: 1px solid #e4ebf3;
        padding-top: 12px;
    }
    dl div {
        display: flex;
        align-items: center;
        text-align: left;
        padding: 13px 9px;
        margin-bottom: 8px;
        background: #f0f6ff;
        gap: 4px;
        border-radius: 4px;
    }
    dl div:nth-child(even) {
        background: #f6f8fb;
    }
    dl div:nth-child(4n + 3) {
        background: #effafa;
    }
    dt {
        width: 36%;
        color: #627188;
        font-size: 13px;
    }
    dd {
        margin: 0;
        overflow-wrap: anywhere;
        flex: 1;
    }
    article {
        display: grid;
        padding: 16px;
        gap: 15px;
        grid-template-columns: 1fr 1.12fr 1.4fr;
        align-content: start;
        min-width: 0;
    }
    section {
        border-radius: 8px;
        box-shadow: 0 1px 4px #314b7007;
    }
    h2 {
        margin: 0 0 17px;
        gap: 8px;
        font-size: 17px;
    }
    h2 svg {
        color: var(--blue);
        stroke-width: 2.4;
    }
    small {
        font-size: 12px;
        font-weight: 400;
        color: #72839b;
    }
    .academic {
        grid-column: 1/-1;
    }
    &.staff .academic {
        grid-column: span 2;
    }
    .metrics {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
    }
    .metric {
        gap: 12px;
        background: linear-gradient(110deg, color-mix(in srgb, var(--c) 9%, white), #fafcff);
        padding: 18px 12px;
        border-radius: 6px;
        font-size: 13px;
        color: #52627c;
    }
    .metric svg {
        background: var(--c);
        color: white;
        padding: 11px;
        width: 46px;
        height: 46px;
        border-radius: 50%;
    }
    .metric b {
        display: block;
        color: #142949;
        font-size: 25px;
        margin-top: 5px;
    }
    .metric b.empty {
        font-size: 17px;
        line-height: 30px;
        color: #637590;
    }
    table {
        border-collapse: collapse;
        width: 100%;
        font-size: 13px;
        text-align: center;
    }
    th,
    td {
        padding: 12px 4px;
        border-bottom: 1px solid #eaf0f6;
    }
    th {
        background: #f4f7fb;
        font-weight: 500;
        color: #52617a;
    }
    td.none {
        color: #8090a7;
        height: 75px;
    }
    .awards {
        grid-row: span 2;
    }
    .schedule {
        grid-row: span 3;
    }
    .schedule h2 {
        flex-wrap: wrap;
    }
    select {
        font-size: 12px;
        border: 1px solid #dce4ee;
        padding: 5px;
        font-weight: 400;
    }
    .schedule select:first-of-type {
        margin-left: auto;
    }
    .schedule table {
        table-layout: fixed;
        font-size: 12px;
    }
    .schedule td,
    .schedule th {
        border: 1px solid #d8e1ed;
        padding: 4px;
        height: 46px;
    }
    .schedule th {
        height: 36px;
    }
    .schedule th:first-child {
        width: 44px;
    }
    .schedule small {
        display: block;
        margin-top: 6px;
        color: #586982;
    }
    .stats {
        display: flex;
        justify-content: space-around;
        text-align: center;
        gap: 5px;
        margin: 22px 0 15px;
        font-size: 13px;
    }
    .stats b {
        display: block;
        font-size: 18px;
        margin-top: 12px;
    }
    .stats small {
        font-size: 14px;
    }
    .stats b small {
        font-weight: 400;
        font-size: 13px;
    }
    .wide {
        grid-column: span 2;
    }
    details {
        margin-top: 10px;
    }
    summary {
        cursor: pointer;
        color: var(--blue);
        font-size: 13px;
    }
    details table {
        margin-top: 9px;
    }
    &.staff .metric {
        gap: 7px;
        padding: 16px 8px;
    }
    &.staff .metric svg {
        width: 36px;
        height: 36px;
        padding: 8px;
    }
    @media (max-width: 1350px) {
        article {
            grid-template-columns: 1fr 1.2fr;
        }
        &.staff .academic {
            grid-column: 1/-1;
        }
        .schedule {
            grid-column: 2;
            grid-row: 2 / span 3;
        }
        .awards {
            grid-row: auto;
        }
        .wide {
            grid-column: 1/-1;
        }
    }
    @media (max-width: 1050px) {
        .metrics {
            grid-template-columns: 1fr 1fr;
        }
        article {
            grid-template-columns: 100%;
        }
        .schedule {
            grid-area: auto;
        }
        &.staff .academic {
            grid-column: 1;
        }
        main {
            grid-template-columns: 220px minmax(0, 1fr);
        }
    }
    @media (max-width: 740px) {
        main {
            display: block;
        }
        header {
            padding: 0 12px;
            gap: 12px;
            height: 50px;
        }
        header strong {
            font-size: 16px;
        }
        header button.chosen {
            font-size: 13px;
            line-height: 47px;
        }
        header span {
            font-size: 12px;
        }
        header span svg {
            display: none;
        }
        article {
            padding: 10px;
            gap: 10px;
        }
        section {
            padding: 12px;
            overflow: auto;
        }
        .photo {
            width: 70px;
            float: left;
            margin-right: 20px;
        }
        aside {
            padding: 14px;
        }
        aside h3 {
            margin: 6px 0;
        }
        dl {
            clear: both;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 5px;
        }
        dl div {
            margin: 0;
            padding: 6px;
            font-size: 12px;
        }
        dt {
            font-size: 11px;
        }
        .metric {
            padding: 10px 6px;
            gap: 6px;
            font-size: 12px;
        }
        .metric svg {
            width: 32px;
            height: 32px;
            padding: 7px;
        }
        .metric b {
            font-size: 20px;
        }
        .schedule table {
            min-width: 325px;
        }
        button {
            padding: 5px 7px;
        }
    }
    @media (min-width: 1351px) {
        &.staff article .roommates {
            grid-column: span 2;
        }
        &.staff article .extra {
            grid-column: 3;
            grid-row: 5;
        }
    }
    h2,
    h3,
    strong,
    b,
    button.chosen {
        font-weight: 600;
    }
    header button {
        height: 100%;
        border-radius: 0;
        padding: 0;
    }
    header button:hover,
    header a:hover {
        opacity: 0.85;
    }
    .scroll {
        overflow: auto;
        max-height: 540px;
    }
    td,
    th {
        overflow-wrap: anywhere;
        vertical-align: middle;
    }
    th {
        white-space: nowrap;
    }
    .schedule .scroll {
        max-height: none;
    }
    .schedule td {
        line-height: 1.35;
    }
    summary {
        display: list-item;
    }
    h4 {
        margin: 12px 0;
    }
    @media (max-width: 740px) {
        header {
            height: auto;
            min-height: 50px;
            flex-wrap: wrap;
            gap: 9px;
        }
        header span {
            display: none;
        }
        header a:first-of-type {
            margin-left: auto;
        }
        header strong {
            font-size: 14px;
        }
        header button,
        header a {
            font-size: 12px;
        }
        header button.chosen {
            font-size: 12px;
        }
        header strong svg {
            display: none;
        }
    }
}
</style>
