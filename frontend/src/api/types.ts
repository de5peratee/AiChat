export interface Entitlements {
  plan: 'free' | 'pro';
  daily_messages: number | null;
  worlds: number | null;
  recent_context: number;
  pins: number;
  providers: 'default' | 'all';
  custom_prompts: boolean;
  voice: boolean;
}

export interface User {
  id: number;
  name: string;
  email: string;
  avatar_url: string | null;
  plan: 'free' | 'pro';
  entitlements?: Entitlements;
  age_confirmed: boolean;
  is_admin: boolean;
  created_at?: string;
}

export interface UserPersona {
  id: number;
  name: string;
  details: string;
  is_default: boolean;
}

export interface WorldOwner {
  id: number;
  name: string;
  avatar_url: string | null;
}

export interface PublicUser {
  id: number;
  name: string;
  avatar_url: string | null;
  created_at: string | null;
}

export interface World {
  id: number;
  owner_id: number;
  owner?: WorldOwner | null;
  title: string;
  tagline: string | null;
  genre: WorldGenre;
  tags: string[];
  description: string;
  rules: string | null;
  tone: string;
  system_prompt: string;
  cover_image_url: string | null;
  visibility: 'private' | 'public' | 'unlisted';
  nsfw: boolean;
  is_featured: boolean;
  chats_count: number;
  created_at: string;
  updated_at: string;
}

export type WorldGenre = 'fantasy' | 'scifi' | 'cyberpunk' | 'horror' | 'romance' | 'history' | 'custom';

export interface Persona {
  id: number;
  world_id: number;
  name: string;
  tagline: string | null;
  tags: string[];
  avatar_url: string | null;
  description: string | null;
  personality: string;
  speaking_style: string;
  backstory: string | null;
  relationships: string | null;
  behavioral_rules: string | null;
  definition: string;
  dialogue_examples: Array<{ role: string; content: string }> | null;
  greetings: string[];
  voice_notes: string | null;
}

export interface Location {
  id: number;
  world_id: number;
  name: string;
  slug: string;
  description: string;
  image_url: string | null;
  entry_condition: string | null;
  sort_order: number;
  is_start: boolean;
  meta: Record<string, unknown> | null;
}

export interface LoreEntry {
  id: number;
  world_id: number;
  title: string;
  content: string;
  keywords: string[];
  enabled: boolean;
  always_on: boolean;
  probability: number;
  sort_order: number;
  priority: number;
  group_label: string | null;
}

export interface PromptTemplate {
  id: number;
  owner_id: number | null;
  name: string;
  system_prompt_body: string;
  temperature: number;
  top_p: number;
  max_tokens: number;
  model: string;
  few_shot_examples: Array<{ role: string; content: string }> | null;
  is_system: boolean;
}

export interface Chat {
  id: number;
  title: string;
  world_id: number;
  world_title: string | null;
  persona_id: number | null;
  persona_name: string | null;
  current_location: { id: number; name: string } | null;
  is_pinned: boolean;
  is_archived: boolean;
  last_message_at: string | null;
  messages_count?: number;
  last_message?: string | null;
  prompt_snapshot?: PromptSnapshot;
  provider?: string | null;
  provider_reset?: boolean;
  settings?: ChatSettings;
  context_estimate?: { tokens: number; limit: number } | null;
  created_at: string;
}

export interface ChatSettings {
  provider?: string | null;
  context?: {
    recent_limit?: number;
    summary_enabled?: boolean;
    lore_enabled?: boolean;
    pins_enabled?: boolean;
    max_context_tokens?: number;
    style?: ChatStyle;
  };
}

export type ChatStyle = 'balanced' | 'cinematic' | 'playful' | 'minimal';

export interface PromptSnapshot {
  version: number;
  rendered_system: string;
  source: Record<string, unknown>;
  params: { temperature: number; top_p: number; max_tokens: number; model: string };
}

export interface ChatMessage {
  id: number;
  chat_id: number;
  role: 'user' | 'assistant' | 'system';
  content: string;
  status: 'sending' | 'streaming' | 'partial' | 'done' | 'failed' | 'superseded';
  parent_id: number | null;
  variant_index: number;
  variants_count: number | null;
  rating: number | null;
  model_used: string | null;
  client_message_id: string;
  error?: string | null;
  created_at: string;
}

export interface AiProvider {
  slug: string;
  name: string;
  models: string[];
  default_model: string | null;
  is_default: boolean;
}

export type MessageOperationType = 'regenerate' | 'fork' | 'delete';

export type MessageOperationStatus = 'queued' | 'running' | 'done' | 'failed';

export interface MessageOperation {
  operation_id: string;
  chat_id: number;
  message_id: number | null;
  type: MessageOperationType;
  status: MessageOperationStatus;
  result: Record<string, unknown> | null;
  error: string | null;
  created_at: string | null;
  updated_at: string | null;
}

export interface MessageVariant {
  id: number;
  variant_index: number;
  content: string;
  status: string;
  model_used: string | null;
  active: boolean;
  created_at: string;
}

export interface LocationEvent {
  id: number;
  from_location_id: number | null;
  to_location_id: number | null;
  trigger: 'ai' | 'manual' | 'system';
  confidence: number | null;
  reason: string | null;
  created_at: string;
}

export interface MemoryPin {
  id: number;
  content: string;
  is_ai: boolean;
  created_at: string;
}

export interface Paginated<T> {
  data: T[];
  meta: {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
}

export interface AuthPayload {
  user: User;
  token: string;
}

export interface SharedWorld {
  id: number;
  title: string;
  owner?: WorldOwner | null;
  tagline: string | null;
  genre: WorldGenre;
  tags: string[];
  description: string;
  rules: string | null;
  tone: string;
  cover_image_url: string | null;
  nsfw: boolean;
  personas: Array<Pick<Persona, 'id' | 'name' | 'tagline' | 'tags' | 'avatar_url' | 'description' | 'speaking_style'>>;
  locations: Array<Pick<Location, 'id' | 'name' | 'slug' | 'description' | 'image_url' | 'entry_condition' | 'sort_order' | 'is_start'>>;
}

export interface SharedChat {
  title: string;
  world_title: string | null;
  persona_name: string | null;
  messages: Array<{ role: string; content: string; created_at: string }>;
}
