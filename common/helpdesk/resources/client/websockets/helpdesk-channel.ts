export const helpdeskChannel = {
  name: 'helpdesk',
  events: {
    conversations: {
      created: '.conversations.created',
      agentChanged: '.conversations.agentChanged',
      groupChanged: '.conversations.groupChanged',
      statusChanged: '.conversations.statusChanged',
    },
    agents: {
      updated: '.agents.updated',
    },
    visitors: {
      created: '.visitors.created',
    },
  },
};
