/** @jsxImportSource react */
import React, { useMemo, useState, useEffect } from 'react';
import {
    Container,
    Stack,
    Title,
    Text,
    Group,
    Paper,
    Textarea,
    Select,
    SegmentedControl,
    Switch,
    Button,
    Badge,
    SimpleGrid,
    Image,
    Divider,
    ActionIcon,
    Loader,
    Drawer,
    NumberInput,
    ScrollArea,
    Tooltip,
} from '@mantine/core';
import { Notifications, notifications } from '@mantine/notifications';
import { AnimatePresence, motion } from 'framer-motion';
import {
    Sparkles,
    RefreshCcw,
    Share2,
    History,
    Download,
    Link,
    WandSparkles,
    FlaskConical,
} from 'lucide-react';
import axios from 'axios';
import { useNavigate } from 'react-router-dom';

const toneOptions = [
    { value: 'funny', label: 'Chaotic Funny', description: 'Playful punchlines with meme-native chaos.' },
    { value: 'sarcastic', label: 'Deadpan Sarcasm', description: 'Dry humor with maximal side-eye energy.' },
    { value: 'wholesome', label: 'Cozy Wholesome', description: 'Gentle, uplifting & internet-approved.' },
    { value: 'dark', label: 'Spicy Dark', description: 'Bold satire with safeguards enabled.' },
    { value: 'random', label: 'Glitch Random', description: 'Absurdist shower-thought territory.' },
];

const mutationOptions = [
    { value: 'variation', label: 'Remix punchline' },
    { value: 'tone-shift', label: 'Shift the mood' },
    { value: 'format-change', label: 'Flip the layout' },
    { value: 'template-swap', label: 'Swap the template' },
];

const templateSpotlight = [
    {
        id: 'drake',
        name: 'Drake Hotline',
        mood: 'Binary choices',
        gradient: ['#ff9a9e', '#fad0c4'],
        description: 'Perfect for comparing good/bad takes with dramatic flair.',
    },
    {
        id: 'distracted-boyfriend',
        name: 'Distracted BF',
        mood: 'Decision paralysis',
        gradient: ['#a18cd1', '#fbc2eb'],
        description: 'Use for priority swaps & spicy side quests.',
    },
    {
        id: 'two-buttons',
        name: 'Two Buttons',
        mood: 'Panic decisions',
        gradient: ['#f6d365', '#fda085'],
        description: 'Highlight dilemmas & impossible product choices.',
    },
    {
        id: 'expanding-brain',
        name: 'Expanding Brain',
        mood: 'Galaxy brain',
        gradient: ['#5ee7df', '#b490ca'],
        description: 'Escalate ideas from basic to enlightened chaos.',
    },
];

const languages = [
    { value: 'en', label: 'English' },
    { value: 'es', label: 'Spanish' },
    { value: 'fr', label: 'French' },
    { value: 'de', label: 'German' },
    { value: 'jp', label: 'Japanese' },
];

const StatCard = ({ label, value, icon: Icon, accent }) => (
    <Paper
        p="lg"
        radius="xl"
        className="stat-card"
        style={{
            border: `1px solid ${accent}`,
            background: 'rgba(12, 12, 29, 0.65)',
            backdropFilter: 'blur(14px)',
        }}
    >
        <Group justify="space-between">
            <div>
                <Text size="xs" c="dimmed" tt="uppercase" fw={700} mb={4}>
                    {label}
                </Text>
                <Title order={3} c="white">
                    {value}
                </Title>
            </div>
            <div className="stat-icon" style={{ background: accent }}>
                <Icon size={22} color="#050505" />
            </div>
        </Group>
    </Paper>
);

const TemplateCard = ({ template, active, onSelect }) => (
    <motion.div whileHover={{ y: -6, scale: 1.01 }} transition={{ type: 'spring', stiffness: 260, damping: 18 }}>
        <Paper
            withBorder
            radius="xl"
            p="lg"
            style={{
                cursor: 'pointer',
                background: active ? 'rgba(255,255,255,0.12)' : 'rgba(11,17,34,0.75)',
                borderColor: active ? 'rgba(255,255,255,0.45)' : 'rgba(255,255,255,0.08)',
                boxShadow: active ? '0 15px 40px rgba(0,0,0,0.35)' : 'none',
            }}
            onClick={() => onSelect(template.id === active ? null : template.id)}
        >
            <Stack gap="xs">
                <Group justify="space-between" align="center">
                    <Text fw={600} c="white">
                        {template.name}
                    </Text>
                    <Badge variant="light" color="gray" radius="md">
                        {template.mood}
                    </Badge>
                </Group>
                <Text size="sm" c="white" opacity={0.75}>
                    {template.description}
                </Text>
                <div
                    className="template-gradient"
                    style={{
                        background: `linear-gradient(135deg, ${template.gradient[0]}, ${template.gradient[1]})`,
                    }}
                />
            </Stack>
        </Paper>
    </motion.div>
);

const MutationCard = ({ mutation, index }) => (
    <motion.div
        initial={{ opacity: 0, y: 20, scale: 0.98 }}
        animate={{ opacity: 1, y: 0, scale: 1 }}
        transition={{ delay: index * 0.05 }}
    >
        <Paper radius="lg" p="md" className="mutation-card" withBorder>
            {mutation.imageUrl ? (
                <Image src={mutation.imageUrl} alt={mutation.caption} radius="md" mb="sm" />
            ) : (
                <Paper p="md" radius="md" withBorder style={{ background: 'rgba(255,255,255,0.03)' }}>
                    <Text size="sm">{mutation.caption}</Text>
                </Paper>
            )}
            <Badge size="sm" variant="gradient" gradient={{ from: 'violet', to: 'cyan' }} mb={6}>
                {mutation.mutationType.replace('-', ' ')}
            </Badge>
            <Text size="sm" c="white" opacity={0.8}>
                {mutation.caption}
            </Text>
        </Paper>
    </motion.div>
);

const HistoryPill = ({ meme, onSelect }) => (
    <Tooltip label="Recall this meme" withArrow>
        <Paper
            radius="xl"
            px="lg"
            py="sm"
            className="history-pill"
            onClick={() => onSelect(meme)}
            style={{ cursor: 'pointer' }}
        >
            <Group gap="xs">
                <History size={16} />
                <Text size="sm" fw={500}>
                    {meme.templateName || 'Freestyle'}
                </Text>
            </Group>
            <Text size="xs" c="white" opacity={0.6}>
                {meme.caption.slice(0, 48)}
                {meme.caption.length > 48 ? '…' : ''}
            </Text>
        </Paper>
    </Tooltip>
);

const Hero = ({ onSurprise, prompt, setPrompt, language, setLanguage, tone, setTone, generateImage, setGenerateImage, status, handleGenerate, navigate }) => (
    <Paper radius="xl" p="xl" className="hero-panel">
        <Stack >
            <Group justify="space-between" align="flex-start">
                <Stack gap={8}>
                    <Group>
                        <Badge size="lg" radius="lg" leftSection={<Sparkles size={16} />}>
                            Evo Meme Lab
                        </Badge>
                        <Button 
                            size="sm" 
                            radius="xl" 
                            variant="subtle" 
                            color="gray" 
                            onClick={() => navigate('/docs')}
                            style={{ color: 'rgba(255,255,255,0.7)' }}
                        >
                            View API Docs
                        </Button>
                    </Group>
                    <Title order={1} c="white" fw={600} style={{ fontSize: 'clamp(2.5rem, 5vw, 3.5rem)' }}>
                        Spin up intelligent memes with cinematic polish.
                    </Title>
                    <Text size="lg" c="white" opacity={0.75} maw={620}>
                        Blend AI captions, pro template layouts, session tracking, evolution trees, and shareable labs—without ever
                        leaving Laravel.
                    </Text>
                </Stack>
                <div className="hero-visual" aria-hidden />
            </Group>

            {/* Prompt Lab moved here */}
            <Paper radius="xl" p="xl" style={{ background: 'rgba(255,255,255,0.05)', border: '1px solid rgba(255,255,255,0.1)' }}>
                <Stack gap="xl">
                    <Group justify="space-between" align="center">
                        <Title order={3} c="white">Prompt Lab</Title>
                        <Button
                            variant="subtle"
                            size="compact-md"
                            onClick={onSurprise}
                            leftSection={<Sparkles size={16} />}
                            color="yellow"
                        >
                            Inspire me
                        </Button>
                    </Group>
                    <Textarea
                        label="Describe the meme you want"
                        placeholder="Ex: Customer success explaining the difference between 'beta' and 'production'..."
                        minRows={3}
                        value={prompt}
                        onChange={(event) => setPrompt(event.currentTarget.value)}
                        styles={{ input: { background: 'rgba(0,0,0,0.3)', color: 'white' }, label: { color: 'white' } }}
                    />
                    <Group grow align="flex-end">
                        <Select
                            label="Language"
                            data={['en', 'es', 'fr', 'de', 'jp']}
                            value={language}
                            onChange={setLanguage}
                            comboboxProps={{ 
                                transitionProps: { transition: 'pop', duration: 200 },
                                classNames: { dropdown: 'glass-dropdown' }
                            }}
                            styles={{ 
                                input: { background: 'rgba(0,0,0,0.3)', color: 'white', border: '1px solid rgba(255,255,255,0.2)' }, 
                                label: { color: 'white' },
                            }}
                        />
                        <SegmentedControl
                            value={tone}
                            onChange={setTone}
                            data={toneOptions.map(opt => ({ label: opt.label, value: opt.value }))}
                            color="violet"
                            styles={{ root: { background: 'rgba(0,0,0,0.3)' }, label: { color: 'white' } }}
                        />
                    </Group>
                    
                    {/* Image Generation Toggle (Disabled) */}
                    {/* <Switch
                        checked={generateImage}
                        onChange={(event) => setGenerateImage(event.currentTarget.checked)}
                        label="Render image immediately"
                        styles={{ label: { color: 'white' } }}
                    /> */}

                    <Button
                        size="lg"
                        radius="xl"
                        leftSection={
                            status === 'generating' ? <Loader size="xs" color="white" /> : <Sparkles size={18} />
                        }
                        loading={status === 'generating'}
                        onClick={handleGenerate}
                        variant="gradient"
                        gradient={{ from: '#ff8177', to: '#ffb347' }}
                        fullWidth
                    >
                        Generate meme
                    </Button>
                </Stack>
            </Paper>
        </Stack>
    </Paper>
);

const Home = () => {
    const navigate = useNavigate();
    const [prompt, setPrompt] = useState('');
    const [tone, setTone] = useState('funny');
    const [language, setLanguage] = useState('en');
    const [templateId, setTemplateId] = useState(null);
    const [generateImage, setGenerateImage] = useState(false);

    const [status, setStatus] = useState('idle');
    const [history, setHistory] = useState([]);
    const [mutations, setMutations] = useState([]);
    const [lastLatency, setLastLatency] = useState(null);

    // Fetch history on mount
    useEffect(() => {
        const fetchHistory = async () => {
            try {
                const { data } = await axios.get('/api/memes/history');
                setHistory(data.history);
            } catch (error) {
                console.error('Failed to fetch history', error);
            }
        };
        fetchHistory();
    }, []);

    // Dummy currentMeme state for stats only, as actual meme display is on result page
    const [statsMemeCount, setStatsMemeCount] = useState({ authored: 0, mutations: 0, latency: 0 });

    useEffect(() => {
        const fetchStats = async () => {
            try {
                const { data } = await axios.get('/api/memes/stats');
                setStatsMemeCount({
                    authored: data.memes_authored,
                    mutations: data.mutations_count,
                    latency: data.latency
                });
            } catch (error) {
                console.error('Failed to fetch stats', error);
            }
        };
        fetchStats();
    }, []);

    const stats = useMemo(
        () => [
            {
                label: 'Memes Authored',
                value: statsMemeCount.authored.toString().padStart(2, '0'),
                icon: Sparkles,
                accent: '#7b5bff',
            },
            {
                label: 'Evolution Mutations',
                value: statsMemeCount.mutations.toString().padStart(2, '0'),
                icon: RefreshCcw,
                accent: '#4dd0e1',
            },
            {
                label: 'Latency (ms)',
                value: statsMemeCount.latency || '—',
                icon: FlaskConical,
                accent: '#ffb347',
            },
        ],
        [statsMemeCount]
    );

    const selectedTone = toneOptions.find((option) => option.value === tone);

    const normalizeMeme = (payload, extra = {}) => {
        let ideaContent = payload?.memeIdea ?? payload?.idea ?? extra?.idea ?? null;

        // Handle case where idea is a structured object
        if (ideaContent && typeof ideaContent === 'object') {
            ideaContent = ideaContent.visualDescription
                || ideaContent.templateSuggestion
                || JSON.stringify(ideaContent);
        }

        return {
            id: payload?.id,
            caption: payload?.caption || '',
            imageUrl: payload?.imageUrl ?? payload?.image_url ?? null,
            templateId: payload?.templateId ?? payload?.template_id ?? null,
            templateName: payload?.templateName ?? payload?.template_name ?? 'Custom Template',
            textOnly: payload?.textOnly ?? extra?.textOnly ?? false,
            idea: ideaContent,
        };
    };

    const pushHistory = (meme) => {
        setHistory((prev) => {
            const next = [meme, ...prev];
            return next.slice(0, 8);
        });
    };

    const handleGenerate = async () => {
        if (!prompt.trim()) {
            notifications.show({
                title: 'Prompt missing',
                message: 'Write a tiny scenario, product insight, or chaotic thought first.',
                color: 'yellow',
            });
            return;
        }

        setStatus('generating');

        try {
            const { data } = await axios.post('/api/memes/generate', {
                prompt: prompt.trim(),
                tone,
                language,
                templateId,
                generateImageMode: generateImage,
            });

            console.log('API Response:', data);

            const meme = normalizeMeme(
                data.meme,
                data.textOnly
                    ? {
                        textOnly: true,
                        idea: data.meme?.memeIdea ?? null,
                    }
                    : {}
            );

            // Update stats logic
            // Update stats logic
            setStatsMemeCount(prev => ({ ...prev, authored: prev.authored + 1, latency: data.generationTime }));
            pushHistory(meme);
            setLastLatency(data.generationTime ?? null);

            notifications.show({
                title: 'Meme ready',
                message: meme.textOnly ? 'Caption ideated. Toggle visuals to render imagery.' : 'Fresh pixels deployed.',
                color: 'green',
            });

            // Navigate to result page
            navigate('/result', { state: { meme } });

        } catch (error) {
            notifications.show({
                title: 'Generation failed',
                message: error.response?.data?.error ?? error.message,
                color: 'red',
            });
        } finally {
            setStatus('idle');
        }
    };

    const randomizePrompt = () => {
        const seeds = [
            'Hot take about AI interns organizing chaotic dashboards',
            'Productivity tips for developers who only ship memes',
            'Marketing update when the app is still down',
            'Release notes for a sentient coffee machine',
            'Daily standup when the roadmap is vaporware',
        ];

        const randomPrompt = seeds[Math.floor(Math.random() * seeds.length)];
        setPrompt(randomPrompt);
    };

    // Callback when history item is clicked - treat as recall/regenerate request or just navigate to view it
    const handleHistorySelect = (meme) => {
        navigate('/result', { state: { meme } });
    };

    return (
        <div className="gradient-backdrop">
            <Container size="xl" py="xl">
                <Stack gap="xl">
                    <Hero 
                        onSurprise={randomizePrompt}
                        prompt={prompt}
                        setPrompt={setPrompt}
                        language={language}
                        setLanguage={setLanguage}
                        tone={tone}
                        setTone={setTone}
                        generateImage={generateImage}
                        setGenerateImage={setGenerateImage}
                        status={status}
                        handleGenerate={handleGenerate}
                        navigate={navigate}
                    />

                    <SimpleGrid cols={{ base: 1, md: 3 }} spacing="lg">
                        {stats.map((stat) => (
                            <StatCard key={stat.label} {...stat} />
                        ))}
                    </SimpleGrid>

                    {/* <Paper radius="xl" p="xl" className="glass-panel"> */}
                        <SimpleGrid cols={{ base: 1, lg: 1 }} spacing="xl"> {/* Removed Prompt Lab grid, keep template grid full width or separate */}
                            {/* Prompt Lab Removed from here */}
                            
                            <Paper radius="xl" p="xl" className="glass-panel">
                                <Stack gap="md">
                                    <Group justify="space-between">
                                        <Title order={4}>Template power-ups</Title>
                                        <Text size="sm" c="dimmed">
                                            Optional
                                        </Text>
                                    </Group>
                                    <SimpleGrid cols={{ base: 1, sm: 2 }} spacing="md">
                                        {templateSpotlight.map((template) => (
                                            <TemplateCard
                                                key={template.id}
                                                template={template}
                                                active={templateId === template.id}
                                                onSelect={setTemplateId}
                                            />
                                        ))}
                                    </SimpleGrid>
                                </Stack>
                            </Paper>
                        </SimpleGrid>
                    {/* </Paper> */}

                    <Paper radius="xl" p="xl" className="glass-panel">
                        <Group justify="space-between" mb="md">
                            <Title order={4}>Session timeline</Title>
                            <Text size="sm" c="dimmed">
                                Every meme request is persisted via Laravel sessions.
                            </Text>
                        </Group>
                        {history.length === 0 ? (
                            <Text c="dimmed">Once you generate memes, recent history will appear here.</Text>
                        ) : (
                            <ScrollArea h={140} type="auto">
                                <Group gap="md">
                                    {history.map((meme) => (
                                        <HistoryPill key={meme.id} meme={meme} onSelect={handleHistorySelect} />
                                    ))}
                                </Group>
                            </ScrollArea>
                        )}
                    </Paper>
                </Stack>
            </Container>
        </div>
    );
};

export default Home;
