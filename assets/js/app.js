import Text from '@helper/Text';
import Modal from '@core/shared/Modal';
import ModalSteps from '@core/shared/ModalSteps';
import Collection from '@core/shared/Collection';
import ConditionalField from '@core/shared/ConditionalField';
import ImagePreview from '@core/shared/ImagePreview';
import ListFilter from '@core/shared/ListFilter';
import TablePager from '@core/shared/TablePager';
import Dropdown from '@core/shared/Dropdown';
import Popover from '@core/shared/Popover';
import SearchSelect from '@core/shared/SearchSelect';
import RemoteSelect from '@core/shared/RemoteSelect';
import ChangeLocale from '@core/website/ChangeLocale';
import ChangePeriod from '@core/website/ChangePeriod';
import SiteMenu from '@core/website/SiteMenu';
import Reservation from '@core/website/Reservation';
import Booking from '@core/website/Booking';
import TicketScanner from '@core/website/TicketScanner';
import Favorite from '@core/website/Favorite';
import SettingsForm from '@core/website/SettingsForm';
import AdminSidebar from '@core/admin/AdminSidebar';
import MarkdownEditor from '@core/admin/MarkdownEditor';
import SocialLink from '@core/admin/SocialLink';
import CountryImport from '@core/admin/CountryImport';
import CityCreate from '@core/admin/CityCreate';
import Sortable from '@core/admin/Sortable';
import AutoSubmit from '@core/admin/AutoSubmit';
import ReportDecision from '@core/admin/ReportDecision';
import NewsletterSending from '@core/admin/NewsletterSending';
import LogExport from '@core/admin/LogExport';
import RoleForm from '@core/admin/RoleForm';
import PhoneInput from '@core/admin/PhoneInput';
import EmailInput from '@core/admin/EmailInput';
import ColorField from '@core/admin/ColorField';
import ColorCode from '@core/admin/ColorCode';
import TikoPackForm from '@core/admin/TikoPackForm';
import TaskBoard from '@core/admin/TaskBoard';
import CookieConsent from '@core/website/CookieConsent';
import EstablishmentGallery from '@core/website/EstablishmentGallery';
import PhotoUpload from '@core/website/PhotoUpload';
import EventMap from '@core/website/EventMap';
import ChoiceGrid from '@core/website/ChoiceGrid';
import RadiusField from '@core/website/RadiusField';
import ServiceThread from '@core/website/ServiceThread';
import IconPicker from '@core/shared/IconPicker';
import ScrollRow from '@core/shared/ScrollRow';
import Carousel from '@core/shared/Carousel';
import Memory from '@core/website/Memory';
import DatePlanner from '@core/website/DatePlanner';
import InstallApp from '@core/website/InstallApp';
import PushDevice from '@core/website/PushDevice';
import StoreProduct from '@core/website/StoreProduct';
import Discover from '@core/website/Discover';
import Share from '@core/website/Share';
import QuestionSuggestions from '@core/website/QuestionSuggestions';
import StatisticsBoard from '@core/website/StatisticsBoard';

const COMPONENTS = [
    Modal,
    ModalSteps,
    Collection,
    ConditionalField,
    ImagePreview,
    ListFilter,
    TablePager,
    Dropdown,
    Popover,
    SearchSelect,
    RemoteSelect,
    ChangeLocale,
    ChangePeriod,
    SiteMenu,
    Reservation,
    Booking,
    TicketScanner,
    Favorite,
    SettingsForm,
    AdminSidebar,
    MarkdownEditor,
    SocialLink,
    CountryImport,
    CityCreate,
    Sortable,
    AutoSubmit,
    ReportDecision,
    NewsletterSending,
    LogExport,
    RoleForm,
    PhoneInput,
    EmailInput,
    ColorField,
    ColorCode,
    TikoPackForm,
    TaskBoard,
    CookieConsent,
    EstablishmentGallery,
    PhotoUpload,
    EventMap,
    ChoiceGrid,
    RadiusField,
    ServiceThread,
    IconPicker,
    Carousel,
    ScrollRow,
    Memory,
    DatePlanner,
    InstallApp,
    PushDevice,
    StoreProduct,
    StatisticsBoard,
    QuestionSuggestions,
    Share,
    Discover,
];

const boot = () => {
    Text.render(document);
    COMPONENTS.forEach((component) => component.mount(document));
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, {
        once: true
    });
} else {
    boot();
}